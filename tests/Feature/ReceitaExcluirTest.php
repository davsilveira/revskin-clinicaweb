<?php

namespace Tests\Feature;

use App\Models\Medico;
use App\Models\Paciente;
use App\Models\Produto;
use App\Models\Receita;
use App\Models\ReceitaItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * "Excluir Receita" da modal de saída: exclui permanentemente só receita aberta que nunca foi enviada.
 */
class ReceitaExcluirTest extends TestCase
{
    use RefreshDatabase;

    private function medicoComReceita(string $status = 'aberta', array $extra = []): array
    {
        $medico = Medico::create(['nome' => 'Dra. Excluir']);
        $user = User::create([
            'name' => 'Dra. Excluir',
            'email' => 'medico-excluir@example.com',
            'password' => Hash::make('password'),
            'role' => 'medico',
            'medico_id' => $medico->id,
            'is_active' => true,
        ]);
        $produto = Produto::create([
            'codigo' => 'EXC-001',
            'nome' => 'Produto Excluir',
            'preco' => 50,
            'ativo' => true,
            'legado_somente_leitura' => false,
        ]);
        $paciente = Paciente::create([
            'nome' => 'Paciente Excluir',
            'medico_id' => $medico->id,
            'cpf' => '529.982.247-25',
        ]);
        $receita = Receita::create(array_merge([
            'numero' => '77-0001',
            'data_receita' => now()->toDateString(),
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
            'status' => $status,
        ], $extra));
        ReceitaItem::create([
            'receita_id' => $receita->id,
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'valor_unitario' => 50,
            'valor_total' => 50,
            'imprimir' => true,
            'grupo' => 'recomendado',
            'ordem' => 0,
        ]);

        return [$user, $receita, $medico];
    }

    public function test_medico_exclui_de_vez_a_propria_receita_aberta(): void
    {
        [$user, $receita] = $this->medicoComReceita();
        $copia = Receita::create([
            'numero' => '77-0002',
            'data_receita' => now()->toDateString(),
            'paciente_id' => $receita->paciente_id,
            'medico_id' => $receita->medico_id,
            'receita_origem_id' => $receita->id,
            'status' => 'aberta',
        ]);

        $this->actingAs($user)
            ->deleteJson(route('receitas.excluir', $receita))
            ->assertOk()
            ->assertJsonPath('redirect', route('receitas.index', ['paciente_id' => $receita->paciente_id]));

        $this->assertDatabaseMissing('receitas', ['id' => $receita->id]);
        $this->assertDatabaseMissing('receita_itens', ['receita_id' => $receita->id]);
        $this->assertNull($copia->fresh()->receita_origem_id);
    }

    public function test_receita_finalizada_nao_e_excluida(): void
    {
        [$user, $receita] = $this->medicoComReceita('finalizada');

        $this->actingAs($user)->deleteJson(route('receitas.excluir', $receita))->assertStatus(422);

        $this->assertDatabaseHas('receitas', ['id' => $receita->id]);
    }

    public function test_receita_aberta_ja_enviada_ao_olist_nao_e_excluida(): void
    {
        [$user, $receita] = $this->medicoComReceita('aberta', ['tiny_pedido_id' => '123']);

        $this->actingAs($user)->deleteJson(route('receitas.excluir', $receita))->assertStatus(422);

        $this->assertDatabaseHas('receitas', ['id' => $receita->id]);
    }

    public function test_medico_nao_exclui_receita_de_outro_medico(): void
    {
        [, $receita] = $this->medicoComReceita();
        $outro = Medico::create(['nome' => 'Dr. Outro']);
        $outroUser = User::create([
            'name' => 'Dr. Outro',
            'email' => 'outro-excluir@example.com',
            'password' => Hash::make('password'),
            'role' => 'medico',
            'medico_id' => $outro->id,
            'is_active' => true,
        ]);

        $this->actingAs($outroUser)->deleteJson(route('receitas.excluir', $receita))->assertForbidden();

        $this->assertDatabaseHas('receitas', ['id' => $receita->id]);
    }

    public function test_receita_sem_assistente_sem_paciente_volta_para_pacientes(): void
    {
        [$user, $receita] = $this->medicoComReceita();

        $this->actingAs($user)->get('/receitas/create')->assertRedirect(route('pacientes.index'));
        $this->actingAs($user)
            ->get('/receitas/create?paciente_id='.$receita->paciente_id)
            ->assertOk();
    }
}
