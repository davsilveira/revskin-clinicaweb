<?php

use App\Http\Controllers\AssistenteReceitaController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CallCenterController;
use App\Http\Controllers\CatalogoExportController;
use App\Http\Controllers\ClinicaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InfosimplesIntegrationController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\MedicoController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RdStationIntegrationController;
use App\Http\Controllers\ReceitaController;
use App\Http\Controllers\RegraCondicionalController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\RelatorioExportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TabelaKarnaughController;
use App\Http\Controllers\TinyIntegrationController;
use App\Http\Controllers\Tools\IntegrationJobsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public routes
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->homeRouteName());
    }

    return Inertia::render('Welcome');
});

// Authentication routes
Route::get('/login', function () {
    return redirect('/');
})->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Password Reset routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
    ->middleware('guest')
    ->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
    ->middleware('guest')
    ->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])
    ->middleware('guest')
    ->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('guest')
    ->name('password.update');

// Protected routes (require authentication)
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/manual', [ManualController::class, 'index'])->name('manual.index');
    Route::get('/manual/pdf', [ManualController::class, 'pdf'])->name('manual.pdf');
    Route::get('/manual/imprimir', [ManualController::class, 'imprimir'])->name('manual.imprimir');

    // Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/medico', [ProfileController::class, 'updateMedico'])->name('profile.medico');
    Route::post('/profile/assinatura', [ProfileController::class, 'uploadAssinatura'])->name('profile.assinatura');

    // API - CEP Lookup
    Route::get('/api/cep/{cep}', [PacienteController::class, 'buscarCep'])->name('api.cep');

    // Pacientes (all authenticated users, filtered by role in controller)
    Route::resource('pacientes', PacienteController::class);
    Route::get('/api/pacientes/search', [PacienteController::class, 'search'])->name('pacientes.search');
    Route::get('/api/pacientes/lookup', [PacienteController::class, 'lookup'])->name('pacientes.lookup');
    // Busca por nome no cadastro de paciente (substitui a busca por CPF) e vínculo de um
    // paciente que já existe no sistema (ex.: cliente trazido do oList).
    Route::get('/api/pacientes/candidatos', [PacienteController::class, 'candidatos'])->name('pacientes.candidatos');
    Route::post('/api/pacientes/{paciente}/vincular', [PacienteController::class, 'vincular'])->name('pacientes.vincular');
    Route::put('/api/pacientes/{paciente}/vinculos/{medico}', [PacienteController::class, 'atualizarVinculo'])->name('pacientes.vinculos.update');
    Route::post('/api/pacientes/autosave', [PacienteController::class, 'autosave'])->name('pacientes.autosave');
    Route::post('/api/pacientes/quick-create', [PacienteController::class, 'quickCreate'])->name('pacientes.quickCreate');

    // Catalogo de produtos (read-only para medicos)
    Route::middleware('role:medico')->group(function () {
        Route::get('/catalogo-produtos', [ProdutoController::class, 'catalogo'])->name('produtos.catalogo');
        Route::post('/catalogo-produtos/export', [CatalogoExportController::class, 'store'])->name('catalogo.export.store');
        Route::get('/catalogo-produtos/export/{catalogoExportRequest}/download', [CatalogoExportController::class, 'download'])->name('catalogo.export.download');
    });

    // Receitas - edicao (medico and admin only) - create must come before {receita} wildcard
    Route::middleware('medico')->group(function () {
        Route::get('/receitas/create', [ReceitaController::class, 'create'])->name('receitas.create');
        Route::post('/receitas', [ReceitaController::class, 'store'])->name('receitas.store');
        Route::get('/receitas/{receita}/edit', [ReceitaController::class, 'edit'])->name('receitas.edit');
        Route::put('/receitas/{receita}', [ReceitaController::class, 'update'])->name('receitas.update');
        Route::delete('/receitas/{receita}', [ReceitaController::class, 'destroy'])->name('receitas.destroy');
        Route::delete('/receitas/{receita}/excluir', [ReceitaController::class, 'excluir'])->name('receitas.excluir');
        Route::post('/receitas/{receita}/cancelar-e-duplicar', [ReceitaController::class, 'cancelarEDuplicar'])->name('receitas.cancelar-e-duplicar');
        Route::get('/api/receitas/{receita}/pode-cancelar', [ReceitaController::class, 'podeCancelar'])->name('receitas.pode-cancelar');
        Route::post('/api/receitas/autosave', [ReceitaController::class, 'autosave'])->name('receitas.autosave');
        Route::patch('/api/receitas/{receita}/itens-anotacoes', [ReceitaController::class, 'patchItensAnotacoes'])->name('receitas.itens-anotacoes.patch');

        // Assistente de Receita
        Route::get('/assistente-receita', [AssistenteReceitaController::class, 'index'])->name('assistente.index');
        Route::post('/assistente-receita/iniciar', [AssistenteReceitaController::class, 'iniciar'])->name('assistente.iniciar');
        Route::post('/assistente-receita/processar', [AssistenteReceitaController::class, 'processar'])->name('assistente.processar');
        Route::post('/assistente-receita/gerar-receita', [AssistenteReceitaController::class, 'gerarReceita'])->name('assistente.gerar');
    });

    // Receitas - copiar, finalizar (médico, admin, call center) — cancelar só em receitas.destroy (middleware medico, admin)
    Route::middleware('role:medico,callcenter')->group(function () {
        Route::post('/receitas/{receita}/copiar', [ReceitaController::class, 'copiar'])->name('receitas.copiar');
        Route::post('/receitas/{receita}/finalizar', [ReceitaController::class, 'finalizar'])->name('receitas.finalizar');
    });

    // Receitas - visualizacao (medico, admin e callcenter)
    Route::middleware('role:medico,callcenter')->group(function () {
        Route::get('/receitas', [ReceitaController::class, 'index'])->name('receitas.index');
        Route::get('/receitas/{receita}', [ReceitaController::class, 'show'])->name('receitas.show');
        Route::get('/receitas/{receita}/pdf', [ReceitaController::class, 'pdf'])->name('receitas.pdf');
    });

    // Call Center (callcenter and admin)
    Route::middleware('callcenter')->group(function () {
        Route::get('/callcenter', [CallCenterController::class, 'index'])->name('callcenter.index');
        Route::get('/callcenter/{atendimento}', [CallCenterController::class, 'show'])->name('callcenter.show');
        Route::put('/callcenter/{atendimento}/status', [CallCenterController::class, 'atualizarStatus'])->name('callcenter.status');
        Route::post('/callcenter/{atendimento}/acompanhamento', [CallCenterController::class, 'addAcompanhamento'])->name('callcenter.acompanhamento');
        Route::post('/callcenter/cancelar', [CallCenterController::class, 'cancelarMultiplos'])->name('callcenter.cancelar');
    });

    // Tools - Infosimples (admin and finance)
    Route::get('/tools/infosimples', [InfosimplesIntegrationController::class, 'tools'])
        ->name('tools.infosimples');
    Route::get('/tools/infosimples/history', [InfosimplesIntegrationController::class, 'history'])
        ->name('tools.infosimples.history');
    Route::post('/tools/infosimples/{type}', [InfosimplesIntegrationController::class, 'lookup'])
        ->where('type', 'cpf|cnpj|cro')
        ->name('tools.infosimples.lookup');
    Route::delete('/tools/infosimples/history', [InfosimplesIntegrationController::class, 'clearHistory'])
        ->name('tools.infosimples.clearHistory');

    // Ferramentas — monitor de jobs de integração (admin)
    Route::middleware('admin')->group(function () {
        Route::get('/tools/integracoes', [IntegrationJobsController::class, 'index'])
            ->name('tools.integracoes.index');
        Route::post('/tools/integracoes/failed/{uuid}/retry', [IntegrationJobsController::class, 'retry'])
            ->name('tools.integracoes.retry');
        Route::post('/tools/integracoes/failed/retry-batch', [IntegrationJobsController::class, 'retryBatch'])
            ->name('tools.integracoes.retry-batch');
        Route::delete('/tools/integracoes/failed/{uuid}', [IntegrationJobsController::class, 'forget'])
            ->name('tools.integracoes.forget');

        Route::get('/tools/importacao-clw2', [\App\Http\Controllers\Tools\ImportacaoClw2Controller::class, 'index'])
            ->name('tools.importacao-clw2.index');
        Route::post('/tools/importacao-clw2/preview', [\App\Http\Controllers\Tools\ImportacaoClw2Controller::class, 'preview'])
            ->name('tools.importacao-clw2.preview');
        Route::post('/tools/importacao-clw2/dry-run', [\App\Http\Controllers\Tools\ImportacaoClw2Controller::class, 'dryRun'])
            ->name('tools.importacao-clw2.dry-run');
        Route::post('/tools/importacao-clw2/apply', [\App\Http\Controllers\Tools\ImportacaoClw2Controller::class, 'apply'])
            ->name('tools.importacao-clw2.apply');
        Route::get('/tools/importacao-clw2/report/{hash}/changes', [\App\Http\Controllers\Tools\ImportacaoClw2Controller::class, 'reportChanges'])
            ->where('hash', '[a-f0-9]+')
            ->name('tools.importacao-clw2.report.changes');
        Route::get('/tools/importacao-clw2/report/{hash}/changes/{id}', [\App\Http\Controllers\Tools\ImportacaoClw2Controller::class, 'reportChange'])
            ->where(['hash' => '[a-f0-9]+', 'id' => '[A-Za-z0-9_-]+'])
            ->name('tools.importacao-clw2.report.change');
    });

    // Cadastros - Produtos (Call Center and Admin)
    Route::middleware('callcenter')->group(function () {
        Route::get('/produtos/export', [ProdutoController::class, 'export'])->name('produtos.export');
        Route::get('/produtos/template', [ProdutoController::class, 'template'])->name('produtos.template');
        Route::post('/produtos/importar-edicoes/preview', [ProdutoController::class, 'importarEdicoesPreview'])->name('produtos.importar-edicoes.preview');
        Route::post('/produtos/importar-edicoes/executar', [ProdutoController::class, 'importarEdicoesExecutar'])->name('produtos.importar-edicoes.executar');
        Route::resource('produtos', ProdutoController::class);
        Route::get('/api/produtos/search', [ProdutoController::class, 'search'])->name('produtos.search');
    });

    // Relatórios - índice e Aquisição de Produtos (admin e médico)
    Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
    Route::get('/relatorios/aquisicao-produtos', [RelatorioController::class, 'aquisicaoProdutos'])->name('relatorios.aquisicao-produtos');
    Route::get('/relatorios/aquisicao-produtos/excel', [RelatorioExportController::class, 'downloadExcelAquisicao'])->name('relatorios.aquisicao-produtos.excel');
    Route::post('/relatorios/aquisicao-produtos/export', [RelatorioExportController::class, 'storeAquisicao'])->name('relatorios.aquisicao-produtos.export.store');
    Route::get('/relatorios/export/{relatorioExportRequest}/download', [RelatorioExportController::class, 'download'])->name('relatorios.export.download');

    // Admin only routes
    Route::middleware('admin')->group(function () {
        // Cadastros - Médicos e Clínicas (Admin only)
        Route::resource('medicos', MedicoController::class);
        Route::post('/medicos/{medico}/assinatura', [MedicoController::class, 'uploadAssinatura'])->name('medicos.assinatura');
        Route::get('/api/medicos/search', [MedicoController::class, 'search'])->name('medicos.search');

        Route::resource('clinicas', ClinicaController::class);
        // Users management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/receitas', [SettingsController::class, 'updateReceitas'])
            ->name('settings.receitas.update');

        // Settings - Tiny ERP integration
        Route::put('/settings/integrations/tiny', [SettingsController::class, 'updateTiny'])
            ->name('settings.tiny.update');
        Route::post('/settings/integrations/tiny/test', [SettingsController::class, 'testTiny'])
            ->name('settings.tiny.test');

        // Exports
        Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
        Route::post('/exports', [ExportController::class, 'store'])->name('exports.store');
        Route::get('/exports/{exportRequest}/download', [ExportController::class, 'download'])->name('exports.download');
        Route::delete('/exports/history', [ExportController::class, 'clearHistory'])->name('exports.history.clear');

        // Assistente - Tabelas Karnaugh (admin only)
        Route::get('/assistente/tabelas-karnaugh', [TabelaKarnaughController::class, 'index'])->name('assistente.tabelas-karnaugh.index');
        Route::get('/assistente/tabelas-karnaugh/{tabelaKarnaugh}', [TabelaKarnaughController::class, 'show'])->name('assistente.tabelas-karnaugh.show');
        Route::post('/assistente/tabelas-karnaugh/validar', [TabelaKarnaughController::class, 'validar'])->name('assistente.tabelas-karnaugh.validar');
        Route::post('/assistente/tabelas-karnaugh/importar', [TabelaKarnaughController::class, 'importar'])->name('assistente.tabelas-karnaugh.importar');
        Route::post('/assistente/tabelas-karnaugh/{tabelaKarnaugh}/padrao', [TabelaKarnaughController::class, 'definirPadrao'])->name('assistente.tabelas-karnaugh.padrao');
        Route::post('/assistente/tabelas-karnaugh/{tabelaKarnaugh}/toggle-ativo', [TabelaKarnaughController::class, 'toggleAtivo'])->name('assistente.tabelas-karnaugh.toggle-ativo');
        Route::delete('/assistente/tabelas-karnaugh/{tabelaKarnaugh}', [TabelaKarnaughController::class, 'destroy'])->name('assistente.tabelas-karnaugh.destroy');
        Route::get('/assistente/tabelas-karnaugh/{tabelaKarnaugh}/download', [TabelaKarnaughController::class, 'download'])->name('assistente.tabelas-karnaugh.download');

        // Assistente - Regras Condicionais (admin only)
        Route::get('/assistente/regras', [RegraCondicionalController::class, 'index'])->name('assistente.regras.index');
        Route::post('/assistente/regras', [RegraCondicionalController::class, 'store'])->name('assistente.regras.store');
        Route::put('/assistente/regras/{regraCondicional}', [RegraCondicionalController::class, 'update'])->name('assistente.regras.update');
        Route::delete('/assistente/regras/{regraCondicional}', [RegraCondicionalController::class, 'destroy'])->name('assistente.regras.destroy');
        Route::post('/assistente/regras/reordenar', [RegraCondicionalController::class, 'reordenar'])->name('assistente.regras.reordenar');

        // Relatórios (apenas admin)
        Route::get('/relatorios/receitas-medico', [RelatorioController::class, 'receitasPorMedico'])->name('relatorios.receitas-medico');
        Route::get('/relatorios/receitas-medico/excel', [RelatorioExportController::class, 'downloadExcelReceitasMedico'])->name('relatorios.receitas-medico.excel');
        Route::post('/relatorios/receitas-medico/export', [RelatorioExportController::class, 'storeReceitasMedico'])->name('relatorios.receitas-medico.export.store');

        // Integração Tiny ERP
        Route::prefix('integracoes/tiny')->name('tiny.')->group(function () {
            Route::get('/', [TinyIntegrationController::class, 'settings'])->name('settings');
            Route::put('/', [TinyIntegrationController::class, 'updateSettings'])->name('settings.update');
            Route::post('/test', [TinyIntegrationController::class, 'testConnection'])->name('test');
            Route::get('/auth-url', [TinyIntegrationController::class, 'getAuthorizationUrl'])->name('auth-url');
            Route::get('/callback', [TinyIntegrationController::class, 'callback'])->name('callback');
            Route::post('/sync-produtos', [TinyIntegrationController::class, 'syncProdutos'])->name('sync-produtos');
            Route::post('/sync-cliente/{paciente}', [TinyIntegrationController::class, 'syncCliente'])->name('sync-cliente');
            Route::post('/disconnect', [TinyIntegrationController::class, 'disconnect'])->name('disconnect');
            Route::get('/pedidos', [TinyIntegrationController::class, 'listarPedidos'])->name('pedidos');
        });

        // Integração RD Station CRM
        Route::put('/settings/integrations/rd-station', [SettingsController::class, 'updateRdStation'])
            ->name('settings.rdstation.update');
        Route::post('/settings/integrations/rd-station/test', [SettingsController::class, 'testRdStation'])
            ->name('settings.rdstation.test');
        Route::get('/settings/integrations/rd-station/webhook-log', [SettingsController::class, 'rdWebhookLog'])
            ->name('settings.rdstation.webhook-log');

        Route::prefix('integracoes/rd-station')->name('rdstation.')->group(function () {
            Route::get('/auth-url', [RdStationIntegrationController::class, 'getAuthorizationUrl'])->name('auth-url');
            Route::get('/callback', [RdStationIntegrationController::class, 'callback'])->name('callback');
            Route::post('/disconnect', [RdStationIntegrationController::class, 'disconnect'])->name('disconnect');
        });
    });
});

// Webhook Tiny ERP (outside auth - receives external requests)
Route::post('/api/webhooks/tiny/pedido-finalizado', [\App\Http\Controllers\WebhookTinyController::class, 'pedidoFinalizado'])
    ->name('webhooks.tiny.pedido-finalizado');

Route::post('/api/webhooks/rd/crm-deal-updated', [\App\Http\Controllers\WebhookRdController::class, 'crmDealUpdated'])
    ->name('webhooks.rd.crm-deal-updated');
