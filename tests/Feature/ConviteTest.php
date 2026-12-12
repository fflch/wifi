<?php

namespace Tests\Feature;

use App\Models\Convite;
use App\Models\RadCheck;
use App\Models\Solicitacao;
use App\Models\Visitante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConviteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function dados($mac = 'aa:bb:cc:dd:ee:01', $extra = [])
    {
        return array_merge([
            'nome' => 'Fulano de Tal',
            'email' => 'fulano@example.com',
            'documento' => '123.456.789-00',
            'motivo' => 'Participar do seminário de linguística',
            'mac' => $mac,
        ], $extra);
    }

    private function liberado($mac)
    {
        return RadCheck::where('username', str_replace(':', '', $mac))->exists();
    }

    private function criaConvite($user, $codigo = 'SEMINARIO26', $validade = null)
    {
        $this->actingAs($user)->post('/convites', array_filter([
            'codigo' => $codigo,
            'validade' => $validade,
            'indeterminada' => $validade ? null : 1,
        ]))->assertSessionHasNoErrors();

        return Convite::where('codigo', strtoupper($codigo))->firstOrFail();
    }

    public function test_autorizador_cria_codigo_e_regras_de_validacao()
    {
        $servidor = $this->servidor();

        $this->actingAs($servidor)->post('/convites', ['codigo' => 'abc12', 'indeterminada' => 1])
            ->assertSessionHasErrors('codigo');
        $this->actingAs($servidor)->post('/convites', ['codigo' => 'abc-123', 'indeterminada' => 1])
            ->assertSessionHasErrors('codigo');
        $this->actingAs($servidor)->post('/convites', ['codigo' => 'abc123'])
            ->assertSessionHasErrors('validade');

        $convite = $this->criaConvite($servidor, 'abc123');
        $this->assertSame('ABC123', $convite->codigo);
        $this->assertNull($convite->valido_ate);

        // Mesmo código (sem diferenciar maiúsculas) não pode repetir
        $this->actingAs($servidor)->post('/convites', ['codigo' => 'AbC123', 'indeterminada' => 1])
            ->assertSessionHasErrors('codigo');

        $this->actingAs($servidor)->get('/convites')->assertOk()->assertSee('ABC123');
    }

    public function test_quem_nao_e_autorizador_nao_cria_codigo()
    {
        $this->actingAs($this->usuario())->get('/convites')->assertForbidden();
        $this->actingAs($this->usuario())->post('/convites', ['codigo' => 'ABC123', 'indeterminada' => 1])->assertForbidden();
    }

    public function test_codigo_valido_aprova_na_hora_em_nome_de_quem_criou()
    {
        $servidor = $this->servidor();
        $convite = $this->criaConvite($servidor, 'SEMINARIO26', now()->addDays(3)->format('Y-m-d'));

        $this->post('/solicitar', $this->dados(extra: ['codigo' => 'seminario26']))->assertRedirect();

        $solicitacao = Solicitacao::firstOrFail();
        $this->assertSame('aprovado', $solicitacao->status);
        $this->assertSame($servidor->id, $solicitacao->user_id);
        $this->assertSame($convite->id, $solicitacao->convite_id);
        $this->assertEquals($convite->valido_ate, $solicitacao->expira_em);
        $this->assertTrue($this->liberado('aa:bb:cc:dd:ee:01'));

        $this->actingAs($servidor)->get("/convites/{$convite->id}")->assertOk()->assertSee('Fulano de Tal');
    }

    public function test_codigo_invalido_nao_cria_solicitacao()
    {
        $this->post('/solicitar', $this->dados(extra: ['codigo' => 'NAOEXISTE']))->assertSessionHasErrors('codigo');
        $this->assertSame(0, Solicitacao::count());
    }

    public function test_sem_codigo_vai_para_aprovacao()
    {
        $this->post('/solicitar', $this->dados())->assertRedirect();
        $this->assertSame('pendente', Solicitacao::firstOrFail()->status);
    }

    public function test_validade_do_codigo_vencida_bloqueia_todos_e_codigo_nao_vale_mais()
    {
        $convite = $this->criaConvite($this->servidor(), 'EVENTO2026', now()->format('Y-m-d'));
        $this->post('/solicitar', $this->dados('aa:bb:cc:dd:ee:01', ['codigo' => 'EVENTO2026']));
        $this->post('/solicitar', $this->dados('aa:bb:cc:dd:ee:02', ['codigo' => 'EVENTO2026']));

        $this->travel(1)->days();
        $this->artisan('app:expira-acessos')->assertSuccessful();

        foreach (Solicitacao::all() as $solicitacao) {
            $this->assertSame('bloqueado', $solicitacao->status);
        }
        $this->assertFalse($this->liberado('aa:bb:cc:dd:ee:01'));
        $this->assertFalse($this->liberado('aa:bb:cc:dd:ee:02'));

        $this->post('/solicitar', $this->dados('aa:bb:cc:dd:ee:03', ['codigo' => 'EVENTO2026']))->assertSessionHasErrors('codigo');
    }

    public function test_excluir_codigo_bloqueia_quem_entrou_por_ele()
    {
        $servidor = $this->servidor();
        $convite = $this->criaConvite($servidor);
        $this->post('/solicitar', $this->dados(extra: ['codigo' => 'SEMINARIO26']));

        // Outro autorizador não exclui
        $this->actingAs($this->servidor())->delete("/convites/{$convite->id}")->assertForbidden();

        $this->actingAs($servidor)->delete("/convites/{$convite->id}")->assertRedirect('/convites');

        $this->assertSoftDeleted($convite);
        $this->assertSame('bloqueado', Solicitacao::firstOrFail()->status);
        $this->assertFalse($this->liberado('aa:bb:cc:dd:ee:01'));

        // A lista de quem entrou continua acessível
        $this->actingAs($servidor)->get("/convites/{$convite->id}")->assertOk()->assertSee('Fulano de Tal');
    }

    public function test_dono_do_codigo_recusa_um_convidado()
    {
        $servidor = $this->servidor();
        $this->criaConvite($servidor);
        $this->post('/solicitar', $this->dados(extra: ['codigo' => 'SEMINARIO26']));
        $solicitacao = Solicitacao::firstOrFail();

        // Outro autorizador não pode recusar quem entrou pelo código de outra pessoa
        $this->actingAs($this->servidor())->patch("/aprovacoes/{$solicitacao->id}/rejeitar", ['mensagem' => 'Não conheço'])->assertForbidden();

        $this->actingAs($servidor)->patch("/aprovacoes/{$solicitacao->id}/rejeitar", ['mensagem' => 'Não participa do evento']);

        $this->assertSame('rejeitado', $solicitacao->fresh()->status);
        $this->assertFalse($this->liberado('aa:bb:cc:dd:ee:01'));
    }

    public function test_aprovacao_com_prazo_bloqueia_depois_do_prazo()
    {
        $this->post('/solicitar', $this->dados());
        $solicitacao = Solicitacao::firstOrFail();

        $this->actingAs($this->servidor())->patch("/aprovacoes/{$solicitacao->id}/aprovar", [
            'validade' => now()->addDay()->format('Y-m-d'),
        ])->assertSessionHasNoErrors();

        $solicitacao->refresh();
        $this->assertSame('aprovado', $solicitacao->status);
        $this->assertEquals(now()->addDay()->endOfDay()->format('Y-m-d H:i:s'), $solicitacao->expira_em->format('Y-m-d H:i:s'));
        $this->assertTrue($this->liberado('aa:bb:cc:dd:ee:01'));

        $this->artisan('app:expira-acessos');
        $this->assertSame('aprovado', $solicitacao->fresh()->status);

        $this->travel(2)->days();
        $this->artisan('app:expira-acessos');
        $this->assertSame('bloqueado', $solicitacao->fresh()->status);
        $this->assertFalse($this->liberado('aa:bb:cc:dd:ee:01'));
    }

    public function test_aprovacao_sem_prazo_nao_expira()
    {
        $this->post('/solicitar', $this->dados());
        $solicitacao = Solicitacao::firstOrFail();

        $this->actingAs($this->servidor())->patch("/aprovacoes/{$solicitacao->id}/aprovar");
        $this->assertNull($solicitacao->fresh()->expira_em);

        $this->travel(400)->days();
        $this->artisan('app:expira-acessos');
        $this->assertSame('aprovado', $solicitacao->fresh()->status);
    }

    public function test_bloqueado_pode_pedir_de_novo_com_ou_sem_codigo()
    {
        $servidor = $this->servidor();
        $convite = $this->criaConvite($servidor);
        $this->post('/solicitar', $this->dados(extra: ['codigo' => 'SEMINARIO26']));
        $this->actingAs($servidor)->delete("/convites/{$convite->id}");
        auth()->logout();

        // O portal mostra o formulário de novo (e não a tela de status)
        $this->get('/solicitar?client_mac=AA:BB:CC:DD:EE:01&ssid='.config('wifi.ssid').'&nbiIP='.config('wifi.nbi_ip'))
            ->assertOk()->assertSee('CÓDIGO DE CONVITE')->assertSee('Fulano de Tal');

        // Sem código: nova solicitação pendente, na lista geral
        $this->post('/solicitar', $this->dados(extra: ['motivo' => 'Reunião com a profa. Maria, sala 120']))->assertRedirect();
        $this->assertSame(2, Solicitacao::count());
        $nova = Visitante::firstOrFail()->ultimaSolicitacao();
        $this->assertSame('pendente', $nova->status);
        $this->assertNull($nova->convite_id);

        // Enquanto pendente, não cria outra
        $this->post('/solicitar', $this->dados());
        $this->assertSame(2, Solicitacao::count());

        // Rejeitada: pode pedir de novo, agora com outro código
        $this->actingAs($servidor)->patch("/aprovacoes/{$nova->id}/rejeitar", ['mensagem' => 'Não identificado']);
        $this->criaConvite($servidor, 'OUTROCODIGO');
        auth()->logout();

        $this->post('/solicitar', $this->dados(extra: ['codigo' => 'OUTROCODIGO']));
        $this->assertSame(3, Solicitacao::count());
        $this->assertSame('aprovado', Visitante::firstOrFail()->ultimaSolicitacao()->status);
        $this->assertTrue($this->liberado('aa:bb:cc:dd:ee:01'));
    }

    public function test_link_de_reavaliacao_antigo_nao_vale_depois_de_novo_pedido()
    {
        $this->post('/solicitar', $this->dados());
        $antiga = Solicitacao::firstOrFail();
        $this->actingAs($this->servidor())->patch("/aprovacoes/{$antiga->id}/rejeitar", ['mensagem' => 'Não identificado']);
        $link = $antiga->fresh()->linkReavaliacao(absoluto: false);
        auth()->logout();

        $this->post('/solicitar', $this->dados(extra: ['motivo' => 'Reunião com a profa. Maria, sala 120']));
        $this->assertSame(2, Solicitacao::count());

        $this->post($link, ['justificativa' => 'Tenho reunião marcada']);
        $this->assertSame('rejeitado', $antiga->fresh()->status);
    }

    public function test_telas_renderizam()
    {
        config(['audit.console' => true]);
        $servidor = $this->servidor();
        $this->post('/solicitar', $this->dados());
        $pendente = Solicitacao::firstOrFail();
        $this->actingAs($servidor)->get('/aprovacoes')->assertOk()->assertSee('liberar até');

        $convite = $this->criaConvite($servidor);
        auth()->logout();
        $this->post('/solicitar', $this->dados('aa:bb:cc:dd:ee:02', ['codigo' => 'SEMINARIO26']));
        $convidado = Visitante::where('mac', 'aa:bb:cc:dd:ee:02')->firstOrFail()->ultimaSolicitacao();
        $this->get("/solicitar/{$convidado->id}")->assertOk()->assertSee('código de convite');

        $this->actingAs($servidor)->get("/aprovacoes/{$convidado->id}")->assertOk()
            ->assertSee('SEMINARIO26')->assertSee('Aprovada por código de convite');
        $this->actingAs($servidor)->delete("/convites/{$convite->id}");
        $this->actingAs($servidor)->get("/aprovacoes/{$convidado->id}")->assertOk()->assertSee('Acesso bloqueado');
        $this->actingAs($servidor)->get('/aprovacoes/minhas')->assertOk();
        auth()->logout();
        $this->get("/solicitar/{$convidado->id}")->assertOk()->assertSee('Acesso Encerrado');
        $this->get("/solicitar/{$pendente->id}")->assertOk();
    }
}
