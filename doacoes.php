<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('doacoes');

if (empty($_SESSION['wizard']) || !is_array($_SESSION['wizard'])) {
    $_SESSION['wizard'] = array('step' => 1, 'instituicao_id' => null, 'selecoes' => array());
}
$wizard = &$_SESSION['wizard'];

$instituicoes = $pdo->query('SELECT * FROM instituicoes WHERE ativo = 1 ORDER BY nome')->fetchAll();
$estoqueItens = $pdo->query('SELECT es.item_id, i.nome, i.unidade, i.multiplicador, i.projeto_id, es.saldo, g.id AS grupo_id, g.nome AS grupo_nome FROM estoque es JOIN itens i ON i.id = es.item_id JOIN grupos_impacto g ON g.id = i.grupo_id WHERE i.ativo = 1 ORDER BY g.nome, i.nome')->fetchAll();

$gruposItens = array();
foreach ($estoqueItens as $it) {
    $gid = $it['grupo_id'];
    if (!isset($gruposItens[$gid])) {
        $gruposItens[$gid] = array('nome' => $it['grupo_nome'], 'itens' => array());
    }
    $gruposItens[$gid]['itens'][] = $it;
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';

    if ($acao === 'ir_passo2') {
        $instId = !empty($_POST['instituicao_id']) ? (int)$_POST['instituicao_id'] : null;
        if (!$instId) {
            $erro = 'Selecione uma instituição para continuar.';
        } else {
            $wizard['instituicao_id'] = $instId;
            $wizard['step'] = 2;
        }
    } elseif ($acao === 'voltar_passo1') {
        $wizard['step'] = 1;
    } elseif ($acao === 'ir_passo3') {
        $selecoes = array();
        if (!empty($_POST['qtd']) && is_array($_POST['qtd'])) {
            foreach ($_POST['qtd'] as $itemId => $qtd) {
                $qtd = max(0, (float)$qtd);
                if ($qtd > 0) {
                    $selecoes[(int)$itemId] = $qtd;
                }
            }
        }
        if (!count($selecoes)) {
            $erro = 'Informe ao menos um item para doar.';
        } else {
            $wizard['selecoes'] = $selecoes;
            $wizard['step'] = 3;
        }
    } elseif ($acao === 'voltar_passo2') {
        $wizard['step'] = 2;
    } elseif ($acao === 'confirmar') {
        $dataDoacao = isset($_POST['data_doacao']) ? $_POST['data_doacao'] : '';
        $wizard['data_doacao'] = $dataDoacao;
        if (empty($wizard['instituicao_id']) || empty($wizard['selecoes'])) {
            $erro = 'Fluxo inválido, reinicie a doação.';
        } elseif (!validar_data($dataDoacao)) {
            $erro = 'Informe uma data válida para a doação (não futura).';
        } else {
            // recalcula vidas e valida saldo no momento da confirmacao
            $itensPorId = array();
            foreach ($estoqueItens as $it) { $itensPorId[$it['item_id']] = $it; }

            // projeto da doacao = projeto comum a todos os itens selecionados; NULL se forem de projetos diferentes
            $projetosSelecionados = array();
            $itensParaVidas = array();
            foreach ($wizard['selecoes'] as $itemId => $qtd) {
                if (!isset($itensPorId[$itemId]) || $qtd > (float)$itensPorId[$itemId]['saldo']) {
                    $erro = 'Saldo insuficiente para um dos itens selecionados. Revise as quantidades.';
                    break;
                }
                $itensParaVidas[] = array('quantidade' => $qtd, 'multiplicador' => $itensPorId[$itemId]['multiplicador']);
                $projetosSelecionados[(int)$itensPorId[$itemId]['projeto_id']] = true;
            }
            $vidasTotal = calcular_vidas($itensParaVidas);
            $projetoId = count($projetosSelecionados) === 1 ? array_key_first($projetosSelecionados) : null;
            if ($projetoId === 0) { $projetoId = null; }

            if (!$erro) {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare('INSERT INTO doacoes (instituicao_id, projeto_id, data_doacao, vidas_impactadas, criado_por) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute(array($wizard['instituicao_id'], $projetoId, $dataDoacao, $vidasTotal, $_SESSION['user_id']));
                    $doacaoId = (int)$pdo->lastInsertId();

                    $stmtItem = $pdo->prepare('INSERT INTO doacao_itens (doacao_id, item_id, quantidade, projeto_id, vidas_impactadas) VALUES (?, ?, ?, ?, ?)');
                    foreach ($wizard['selecoes'] as $itemId => $qtd) {
                        $itemProjetoId = !empty($itensPorId[$itemId]['projeto_id']) ? (int)$itensPorId[$itemId]['projeto_id'] : null;
                        $itemVidas = calcular_vidas(array(array('quantidade' => $qtd, 'multiplicador' => $itensPorId[$itemId]['multiplicador'])));
                        $stmtItem->execute(array($doacaoId, $itemId, $qtd, $itemProjetoId, $itemVidas));
                        estoque_movimentar($pdo, (int)$itemId, -$qtd, 'doacao', 'doacao', $doacaoId);
                    }

                    // gera o numero sequencial do termo no padrao oficial "NNN/AAAA" (sequencia reinicia a cada ano da data da doacao)
                    $ano = date('Y', strtotime($dataDoacao));
                    $numerosExistentes = $pdo->query("SELECT numero FROM termos WHERE numero LIKE '%/" . $ano . "'")->fetchAll(PDO::FETCH_COLUMN);
                    $numeroInicial = (int)config_get($pdo, 'termo_numero_inicial', '1');
                    $numero = proximo_numero_termo($numerosExistentes, $ano, $numeroInicial);

                    $stmt = $pdo->prepare('INSERT INTO termos (doacao_id, numero, emitido_em) VALUES (?, ?, ?)');
                    $stmt->execute(array($doacaoId, $numero, $dataDoacao));
                    $termoId = (int)$pdo->lastInsertId();

                    auditar($pdo, 'criar', 'doacoes', $doacaoId, null, array(
                        'instituicao_id' => $wizard['instituicao_id'], 'projeto_id' => $projetoId,
                        'data_doacao' => $dataDoacao, 'vidas_impactadas' => $vidasTotal,
                        'itens' => $wizard['selecoes'],
                    ));
                    auditar($pdo, 'criar', 'termos', $termoId, null, array('doacao_id' => $doacaoId, 'numero' => $numero, 'emitido_em' => $dataDoacao));

                    $pdo->commit();
                } catch (RuntimeException $ex) {
                    $pdo->rollBack();
                    $erro = 'Saldo insuficiente para um dos itens selecionados. Revise as quantidades.';
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    error_log($ex->getMessage());
                    $erro = 'Não foi possível registrar a doação. Tente novamente.';
                }

                if (!$erro) {
                    $_SESSION['wizard'] = array('step' => 1, 'instituicao_id' => null, 'selecoes' => array());
                    flash_set('Doação confirmada. Termo ' . $numero . ' gerado.');
                    redirect('termo.php?id=' . $termoId);
                }
            }
        }
    }
}

$instituicaoSelecionada = null;
if (!empty($wizard['instituicao_id'])) {
    foreach ($instituicoes as $i) {
        if ((int)$i['id'] === (int)$wizard['instituicao_id']) { $instituicaoSelecionada = $i; break; }
    }
}

$vidasTotalPreview = 0;
$resumoItens = array();
if ($wizard['step'] === 3 && !empty($wizard['selecoes'])) {
    $itensPorId = array();
    foreach ($estoqueItens as $it) { $itensPorId[$it['item_id']] = $it; }
    $itensParaVidasPreview = array();
    foreach ($wizard['selecoes'] as $itemId => $qtd) {
        if (isset($itensPorId[$itemId])) {
            $itensParaVidasPreview[] = array('quantidade' => $qtd, 'multiplicador' => $itensPorId[$itemId]['multiplicador']);
            $resumoItens[] = array('nome' => $itensPorId[$itemId]['nome'], 'qtd' => $qtd, 'unidade' => $itensPorId[$itemId]['unidade']);
        }
    }
    $vidasTotalPreview = calcular_vidas($itensParaVidasPreview);
}

require __DIR__ . '/includes/layout_top.php';
?>
<div class="fw-bold mb-1" style="font-size:1.35rem">Direcionamento de Doações</div>
<div class="text-muted mb-4">Selecione a instituição e os itens a serem doados</div>

<?php if ($erro) { ?>
  <div class="alert alert-danger small"><?php echo e($erro); ?></div>
<?php } ?>

<div class="d-flex align-items-center gap-2 mb-4">
  <?php
  $steps = array(1 => 'Instituição', 2 => 'Itens', 3 => 'Confirmação');
  $i = 0;
  foreach ($steps as $num => $label) {
      $i++;
      $active = $num === $wizard['step'];
      $done = $num < $wizard['step'];
      $bg = ($active || $done) ? 'var(--blue)' : '#EEF0F3';
      $color = ($active || $done) ? '#fff' : '#98A2B3';
      $textColor = $active ? 'var(--navy)' : '#98A2B3';
  ?>
    <div class="d-flex align-items-center gap-2">
      <div class="wizard-num" style="background:<?php echo $bg; ?>;color:<?php echo $color; ?>"><?php echo $num; ?></div>
      <div class="small fw-semibold" style="color:<?php echo $textColor; ?>"><?php echo $label; ?></div>
    </div>
    <?php if ($i < count($steps)) { ?><div class="wizard-line"></div><?php } ?>
  <?php } ?>
</div>

<?php if ($wizard['step'] === 1) { ?>
  <div class="card p-3">
    <div class="fw-semibold mb-3" style="font-size:.9rem">Selecione a instituição beneficiada</div>
    <input type="text" id="buscaInstituicao" class="form-control mb-3" style="max-width:320px" placeholder="Buscar instituição por nome, bairro ou tipo...">
    <form method="post">
      <?php csrf_field(); ?>
      <input type="hidden" name="acao" value="ir_passo2">
      <div class="row g-2 mb-3" id="listaInstituicoes">
        <?php foreach ($instituicoes as $i) {
            $busca = mb_strtolower($i['nome'] . ' ' . $i['bairro'] . ' ' . $i['tipo']);
            $meta = implode(' · ', array_filter(array($i['bairro'], $i['tipo'])));
        ?>
          <div class="col-md-6 inst-card-col" data-busca="<?php echo e($busca); ?>">
            <label class="inst-card d-block p-2 px-3">
              <input type="radio" name="instituicao_id" value="<?php echo $i['id']; ?>" class="form-check-input me-2" <?php echo ($wizard['instituicao_id'] == $i['id']) ? 'checked' : ''; ?>>
              <span class="fw-semibold" style="font-size:.9rem"><?php echo e($i['nome']); ?></span>
              <?php if ($meta) { ?><div class="text-muted small ms-4"><?php echo e($meta); ?></div><?php } ?>
            </label>
          </div>
        <?php } ?>
        <div class="col-12 text-muted small py-2 d-none" id="semResultadoInstituicao">Nenhuma instituição encontrada.</div>
      </div>
      <div class="selecao-footer d-flex justify-content-between align-items-center">
        <div class="small text-muted" id="resumoInstSelecionada">Nenhuma instituição selecionada</div>
        <button type="submit" class="btn btn-sigis">Continuar</button>
      </div>
    </form>
  </div>
  <script>
    (function () {
      var input = document.getElementById('buscaInstituicao');
      var cols = document.querySelectorAll('#listaInstituicoes .inst-card-col');
      var semResultado = document.getElementById('semResultadoInstituicao');
      input.addEventListener('input', function () {
        var termo = input.value.trim().toLowerCase();
        var visiveis = 0;
        cols.forEach(function (col) {
          var match = col.dataset.busca.indexOf(termo) !== -1;
          col.classList.toggle('d-none', !match);
          if (match) visiveis++;
        });
        semResultado.classList.toggle('d-none', visiveis !== 0);
      });
    })();

    (function () {
      var radios = document.querySelectorAll('input[name="instituicao_id"]');
      var resumo = document.getElementById('resumoInstSelecionada');

      function atualizarResumo() {
        var checked = document.querySelector('input[name="instituicao_id"]:checked');
        resumo.textContent = '';
        if (checked) {
          var nome = checked.closest('label').querySelector('.fw-semibold').textContent;
          resumo.appendChild(document.createTextNode('Destinado a: '));
          var strong = document.createElement('strong');
          strong.className = 'text-dark';
          strong.textContent = nome;
          resumo.appendChild(strong);
        } else {
          resumo.textContent = 'Nenhuma instituição selecionada';
        }
      }
      radios.forEach(function (r) { r.addEventListener('change', atualizarResumo); });
      atualizarResumo();
    })();
  </script>
<?php } elseif ($wizard['step'] === 2) { ?>
  <div class="card p-3">
    <div class="fw-semibold mb-1" style="font-size:.9rem">Selecione os itens e quantidades</div>
    <div class="text-muted small mb-3">Destinado a: <strong class="text-dark"><?php echo e($instituicaoSelecionada ? $instituicaoSelecionada['nome'] : '—'); ?></strong></div>
    <input type="text" id="buscaItem" class="form-control mb-3" style="max-width:320px" placeholder="Buscar item por nome...">
    <form method="post">
      <?php csrf_field(); ?>
      <div class="accordion mb-0" id="acordeaoItens">
        <?php
        $temSelecaoAlguma = !empty($wizard['selecoes']);
        $primeiroGrupo = true;
        foreach ($gruposItens as $gid => $grupo) {
            $selecionadosNoGrupo = 0;
            foreach ($grupo['itens'] as $it) {
                if (!empty($wizard['selecoes'][$it['item_id']])) { $selecionadosNoGrupo++; }
            }
            $expandir = $selecionadosNoGrupo > 0 || (!$temSelecaoAlguma && $primeiroGrupo);
            $primeiroGrupo = false;
        ?>
          <div class="accordion-item item-grupo" data-grupo-id="<?php echo $gid; ?>" data-expandido-inicial="<?php echo $expandir ? '1' : '0'; ?>">
            <h2 class="accordion-header">
              <button class="accordion-button <?php echo $expandir ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grupo-<?php echo $gid; ?>">
                <?php echo e($grupo['nome']); ?>
                <span class="badge rounded-pill ms-2" style="background:var(--bg);color:var(--muted);font-weight:600"><?php echo count($grupo['itens']); ?> itens</span>
                <?php if ($selecionadosNoGrupo > 0) { ?>
                  <span class="badge rounded-pill ms-2 badge-selecionados"><?php echo $selecionadosNoGrupo; ?> selecionado<?php echo $selecionadosNoGrupo > 1 ? 's' : ''; ?></span>
                <?php } ?>
              </button>
            </h2>
            <div id="grupo-<?php echo $gid; ?>" class="accordion-collapse collapse <?php echo $expandir ? 'show' : ''; ?>">
              <div class="accordion-body p-0">
                <div class="table-responsive">
                  <table class="table table-sigis mb-0">
                    <thead><tr><th class="ps-3">Item</th><th>Disponível</th><th>Qtd. a doar</th><th class="pe-3">Vidas (mult.)</th></tr></thead>
                    <tbody>
                      <?php foreach ($grupo['itens'] as $it) {
                          $qtdAtual = isset($wizard['selecoes'][$it['item_id']]) ? $wizard['selecoes'][$it['item_id']] : 0;
                          $step = in_array($it['unidade'], array('un', 'par')) ? '1' : '0.1';
                      ?>
                        <tr data-busca="<?php echo e(mb_strtolower($it['nome'])); ?>">
                          <td class="ps-3 fw-medium text-dark"><?php echo e($it['nome']); ?></td>
                          <td><?php echo fmt_num_min($it['saldo']) . ' ' . e($it['unidade']); ?></td>
                          <td><input type="number" step="<?php echo $step; ?>" min="0" max="<?php echo (float)$it['saldo']; ?>" data-mult="<?php echo (float)$it['multiplicador']; ?>" name="qtd[<?php echo $it['item_id']; ?>]" value="<?php echo $qtdAtual ?: ''; ?>" class="form-control form-control-sm qtd-doar" style="width:110px"></td>
                          <td class="pe-3 fw-bold" style="color:var(--blue)"><?php echo fmt_num_min($it['multiplicador']); ?> / <?php echo e($it['unidade']); ?></td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        <?php } ?>
        <div id="semResultadoItem" class="d-none text-center text-muted py-3">Nenhum item encontrado.</div>
      </div>
      <div class="selecao-footer d-flex justify-content-between align-items-center">
        <div class="small text-muted">
          <span id="resumoSelecaoCount" class="fw-bold text-dark">0</span>
          <span id="resumoSelecaoLabel">itens selecionados</span>
          <span class="mx-1">·</span>
          <span id="resumoSelecaoVidas" class="fw-bold" style="color:var(--blue)">0,0</span> vidas estimadas
        </div>
        <div class="d-flex gap-2">
          <button type="submit" formnovalidate name="acao" value="voltar_passo1" class="btn btn-sigis-outline">Voltar</button>
          <button type="submit" name="acao" value="ir_passo3" class="btn btn-sigis">Revisar doação</button>
        </div>
      </div>
    </form>
  </div>
  <script>
    (function () {
      var input = document.getElementById('buscaItem');
      var grupos = document.querySelectorAll('.item-grupo');
      var semResultado = document.getElementById('semResultadoItem');

      function aplicarBusca() {
        var termo = input.value.trim().toLowerCase();
        var totalVisivel = 0;
        grupos.forEach(function (grupo) {
          var linhas = grupo.querySelectorAll('tr[data-busca]');
          var visiveisGrupo = 0;
          linhas.forEach(function (tr) {
            var match = tr.dataset.busca.indexOf(termo) !== -1;
            tr.classList.toggle('d-none', !match);
            if (match) visiveisGrupo++;
          });
          grupo.classList.toggle('d-none', visiveisGrupo === 0);
          totalVisivel += visiveisGrupo;

          var collapseEl = grupo.querySelector('.accordion-collapse');
          var bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
          if (termo) {
            if (visiveisGrupo > 0) { bsCollapse.show(); }
          } else {
            if (grupo.dataset.expandidoInicial === '1') { bsCollapse.show(); } else { bsCollapse.hide(); }
          }
        });
        semResultado.classList.toggle('d-none', totalVisivel !== 0);
      }
      input.addEventListener('input', aplicarBusca);
    })();

    (function () {
      var inputs = document.querySelectorAll('.qtd-doar');
      var elCount = document.getElementById('resumoSelecaoCount');
      var elLabel = document.getElementById('resumoSelecaoLabel');
      var elVidas = document.getElementById('resumoSelecaoVidas');

      function atualizarResumo() {
        var count = 0, vidas = 0;
        inputs.forEach(function (inp) {
          var v = parseFloat(inp.value);
          if (v > 0) { count++; vidas += v * parseFloat(inp.dataset.mult || 0); }
        });
        elCount.textContent = count;
        elLabel.textContent = count === 1 ? 'item selecionado' : 'itens selecionados';
        elVidas.textContent = vidas.toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
      }
      inputs.forEach(function (inp) { inp.addEventListener('input', atualizarResumo); });
      atualizarResumo();
    })();
  </script>
<?php } elseif ($wizard['step'] === 3) { ?>
  <div class="card p-4">
    <div class="fw-semibold mb-3" style="font-size:.9rem">Resumo da doação</div>
    <div class="row mb-3">
      <div class="col-6">
        <div class="text-uppercase small text-muted fw-semibold mb-1">Instituição</div>
        <div class="fw-semibold text-dark"><?php echo e($instituicaoSelecionada ? $instituicaoSelecionada['nome'] : '—'); ?></div>
      </div>
      <div class="col-6">
        <div class="text-uppercase small text-muted fw-semibold mb-1">Itens selecionados</div>
        <div class="fw-semibold text-dark"><?php echo count($resumoItens); ?></div>
      </div>
    </div>
    <div class="d-flex flex-column gap-2 mb-3">
      <?php foreach ($resumoItens as $r) { ?>
        <div class="d-flex justify-content-between px-3 py-2 rounded small" style="background:var(--bg)">
          <div class="fw-medium text-dark"><?php echo e($r['nome']); ?></div>
          <div class="text-secondary"><?php echo fmt_num_min($r['qtd']) . ' ' . e($r['unidade']); ?></div>
        </div>
      <?php } ?>
    </div>
    <div class="summary-box d-flex justify-content-between align-items-center p-3 mb-3">
      <div class="fw-semibold small" style="color:var(--accent-text)">Total de vidas impactadas nesta doação</div>
      <div class="fw-bold fs-3" style="color:var(--blue)"><?php echo fmt_num($vidasTotalPreview, 1); ?></div>
    </div>
    <form method="post">
      <?php csrf_field(); ?>
      <div class="mb-3" style="max-width:220px">
        <label class="form-label small fw-semibold">Data da doação</label>
        <input type="date" name="data_doacao" class="form-control" value="<?php echo e($wizard['data_doacao'] ?? date('Y-m-d')); ?>" max="<?php echo date('Y-m-d'); ?>" required>
      </div>
      <div class="d-flex justify-content-between">
        <button type="submit" formnovalidate name="acao" value="voltar_passo2" class="btn btn-sigis-outline">Voltar</button>
        <button type="submit" name="acao" value="confirmar" class="btn btn-sigis-green">Confirmar e Gerar Termo de Doação</button>
      </div>
    </form>
  </div>
<?php } ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
