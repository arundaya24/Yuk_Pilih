<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Poll;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class YukPilihFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        $token = auth('api')->login($user);

        return [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ];
    }

    public function test_auth_me_includes_division_relation_and_preserves_required_fields(): void
    {
        $division = Division::create(['name' => 'TI']);
        $user = User::create([
            'division_id' => $division->id,
            'username' => 'ti1',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        $response = $this->postJson('/api/auth/me', [], $this->authHeaders($user));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'division_id',
                'division_name',
                'division' => ['id', 'name'],
                'username',
                'role',
                'is_default_password',
                'created_at',
                'updated_at',
            ])
            ->assertJson([
                'id' => $user->id,
                'division_id' => $division->id,
                'division_name' => 'TI',
                'division' => [
                    'id' => $division->id,
                    'name' => 'TI',
                ],
                'username' => 'ti1',
                'role' => 'user',
                'is_default_password' => false,
            ]);
    }

    public function test_poll_response_includes_has_voted_and_division_breakdown_rules(): void
    {
        $divTi = Division::create(['name' => 'TI']);
        $divKeu = Division::create(['name' => 'Keuangan']);
        $divKosong = Division::create(['name' => 'Pengadaan']);

        $admin = User::create([
            'division_id' => $divTi->id,
            'username' => 'admin',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_default_password' => false,
        ]);

        $userTi = User::create([
            'division_id' => $divTi->id,
            'username' => 'user_ti',
            'password' => Hash::make('pass123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        $userKeu1 = User::create([
            'division_id' => $divKeu->id,
            'username' => 'user_keu1',
            'password' => Hash::make('pass123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        $userKeu2 = User::create([
            'division_id' => $divKeu->id,
            'username' => 'user_keu2',
            'password' => Hash::make('pass123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        $createRes = $this->postJson('/v1/api/poll', [
            'title' => 'Pemilihan Framework',
            'description' => 'Pilih framework backend',
            'deadline' => Carbon::now()->addHours(2)->format('Y-m-d H:i:s'),
            'choices' => ['Laravel', 'Express'],
        ], $this->authHeaders($admin));

        $createRes->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'title',
                'description',
                'deadline',
                'created_by',
                'created_at',
                'creator',
                'has_voted',
                'result',
                'choices',
                'division_breakdown',
            ]);

        $pollId = $createRes->json('id');
        $choices = $createRes->json('choices');
        $laravelId = $choices[0]['id'];
        $expressId = $choices[1]['id'];

        // Before voting: user sees result = null, no division_breakdown, has_voted = false
        $beforeVoteRes = $this->getJson("/v1/api/poll/{$pollId}", $this->authHeaders($userTi));
        $beforeVoteRes->assertStatus(200)
            ->assertJson([
                'has_voted' => false,
                'result' => null,
            ]);
        $this->assertArrayNotHasKey('division_breakdown', $beforeVoteRes->json());

        // Admin cannot vote (401)
        $this->postJson("/v1/api/poll/{$pollId}/vote/{$laravelId}", [], $this->authHeaders($admin))
            ->assertStatus(401);

        // User TI votes Laravel (TI: Menang Laravel -> 1.0)
        $this->postJson("/v1/api/poll/{$pollId}/vote/{$laravelId}", [], $this->authHeaders($userTi))
            ->assertStatus(200);

        // User Keu1 votes Laravel, User Keu2 votes Express (Keuangan: Seri -> 0.5 each)
        $this->postJson("/v1/api/poll/{$pollId}/vote/{$laravelId}", [], $this->authHeaders($userKeu1))
            ->assertStatus(200);
        $this->postJson("/v1/api/poll/{$pollId}/vote/{$expressId}", [], $this->authHeaders($userKeu2))
            ->assertStatus(200);

        // After voting: userTi sees has_voted = true, result, and division_breakdown
        $afterVoteRes = $this->getJson("/v1/api/poll/{$pollId}", $this->authHeaders($userTi));
        $afterVoteRes->assertStatus(200)
            ->assertJson([
                'has_voted' => true,
            ]);

        $data = $afterVoteRes->json();
        $this->assertNotNull($data['result']);
        $this->assertSame(1.5, (float) $data['result'][0]['point']);
        $this->assertSame(0.5, (float) $data['result'][1]['point']);

        $breakdown = collect($data['division_breakdown'])->keyBy('division_name');
        $this->assertSame('Menang', $breakdown['TI']['status']);
        $this->assertSame(1, $breakdown['TI']['choices'][0]['votes']);
        $this->assertSame(1.0, (float) $breakdown['TI']['choices'][0]['point']);

        $this->assertSame('Seri', $breakdown['Keuangan']['status']);
        $this->assertSame(0.5, (float) $breakdown['Keuangan']['choices'][0]['point']);
        $this->assertSame(0.5, (float) $breakdown['Keuangan']['choices'][1]['point']);

        $this->assertSame('Belum Ada Suara', $breakdown[$divKosong->name]['status']);
        $this->assertSame(0, $breakdown[$divKosong->name]['total_votes']);
    }

    public function test_import_users_command_creates_divisions_and_is_idempotent(): void
    {
        $csvPath = storage_path('framework/testing_import_users.csv');
        file_put_contents($csvPath, implode("\n", [
            'username,password,role,division',
            'budi,rahasia123,user,Humas',
            'ani,rahasia456,admin,TI',
        ]));

        try {
            $this->artisan('import:users', ['file' => $csvPath])
                ->assertExitCode(0);

            $humas = Division::where('name', 'Humas')->first();
            $this->assertNotNull($humas);

            $budi = User::where('username', 'budi')->first();
            $this->assertNotNull($budi);
            $this->assertSame('user', $budi->role);
            $this->assertSame($humas->id, $budi->division_id);
            $this->assertTrue($budi->is_default_password);
            $this->assertTrue(Hash::check('rahasia123', $budi->password));

            // Run a second time with updated password/division: should update without duplicating
            file_put_contents($csvPath, implode("\n", [
                'username,password,role,division',
                'budi,barupass789,user,Humas',
                'ani,rahasia456,admin,TI',
            ]));

            $this->artisan('import:users', ['file' => $csvPath])
                ->assertExitCode(0);

            $this->assertSame(1, User::where('username', 'budi')->count());
            $this->assertSame(1, Division::where('name', 'Humas')->count());
            $budi->refresh();
            $this->assertTrue(Hash::check('barupass789', $budi->password));
            $this->assertTrue($budi->is_default_password);
        } finally {
            @unlink($csvPath);
        }
    }

    public function test_expired_poll_reveals_breakdown_even_without_voting_and_blocks_late_vote(): void
    {
        $divTi = Division::create(['name' => 'TI']);
        $admin = User::create([
            'division_id' => $divTi->id,
            'username' => 'admin2',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_default_password' => false,
        ]);
        $user = User::create([
            'division_id' => $divTi->id,
            'username' => 'user2',
            'password' => Hash::make('pass123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        $poll = Poll::create([
            'title' => 'Poll Kadaluarsa',
            'description' => 'Sudah lewat tenggat',
            'deadline' => Carbon::now()->subMinutes(5),
            'created_by' => $admin->id,
        ]);
        $choiceA = $poll->choices()->create(['choice' => 'A']);
        $poll->choices()->create(['choice' => 'B']);

        $showRes = $this->getJson("/v1/api/poll/{$poll->id}", $this->authHeaders($user));
        $showRes->assertStatus(200)
            ->assertJson([
                'has_voted' => false,
            ]);
        $this->assertNotNull($showRes->json('result'));
        $this->assertIsArray($showRes->json('division_breakdown'));

        $this->postJson("/v1/api/poll/{$poll->id}/vote/{$choiceA->id}", [], $this->authHeaders($user))
            ->assertStatus(422)
            ->assertJson(['message' => 'voting deadline']);
    }

    public function test_import_users_supports_division_id_and_missing_file(): void
    {
        $div = Division::create(['name' => 'Keuangan']);
        $csvPath = storage_path('framework/testing_import_div_id.csv');
        file_put_contents($csvPath, implode("\n", [
            'username,password,role,division_id',
            "fina,pass123,user,{$div->id}",
        ]));

        try {
            $this->artisan('import:users', ['file' => $csvPath])
                ->assertExitCode(0);

            $fina = User::where('username', 'fina')->first();
            $this->assertNotNull($fina);
            $this->assertSame($div->id, $fina->division_id);
        } finally {
            @unlink($csvPath);
        }

        $this->artisan('import:users', ['file' => 'file_yang_tidak_ada.csv'])
            ->assertExitCode(1);
    }

    public function test_yukpilih_view_renders_expected_features_without_registration(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Lihat Rincian Perhitungan per Divisi')
            ->assertSee('Sedang Berjalan')
            ->assertSee('Sudah Memilih')
            ->assertSee('Tenggat telah berakhir')
            ->assertSee('currentUser.is_default_password')
            ->assertDontSee('Daftar Akun');
    }

    public function test_vote_requires_valid_user_division(): void
    {
        $div = Division::create(['name' => 'TI']);
        $admin = User::create([
            'division_id' => $div->id,
            'username' => 'admin_div',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_default_password' => false,
        ]);
        $userWithoutDiv = User::create([
            'division_id' => null,
            'username' => 'user_no_div',
            'password' => Hash::make('pass123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        $poll = Poll::create([
            'title' => 'Poll Uji Divisi',
            'description' => 'Pastikan user tanpa divisi tidak memicu error 500',
            'deadline' => Carbon::now()->addHour(),
            'created_by' => $admin->id,
        ]);
        $choice = $poll->choices()->create(['choice' => 'Ya']);
        $poll->choices()->create(['choice' => 'Tidak']);

        $this->postJson("/v1/api/poll/{$poll->id}/vote/{$choice->id}", [], $this->authHeaders($userWithoutDiv))
            ->assertStatus(422)
            ->assertJson(['message' => 'user division is required']);
    }
}
