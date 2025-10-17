<?php
session_start();

define('VERSION', '1.3.0'); // versão nova com sistema multi-escolas
define('SYSTEM_NAME', 'Escola Senai Web');
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');
define('STUDENT_USER', 'aluno');
define('STUDENT_PASS', 'aluno123');

define('MIN_MEDIA', 6.0);
define('MIN_FREQ', 75.0);

/* ---------- INICIALIZAÇÃO ---------- */
if (!isset($_SESSION['escolas'])) {
    $_SESSION['escolas'] = [
        'SENAI' => [
            ['nome' => 'João Silva', 'notas' => [7.0, 8.5, 6.0], 'frequencia' => 88.0],
            ['nome' => 'Maria Oliveira', 'notas' => [5.0, 6.0, 4.5], 'frequencia' => 70.0],
        ]
    ];
}
if (!isset($_SESSION['escola'])) {
    $_SESSION['escola'] = 'SENAI';
}

/* Funções utilitárias */
function calcular_media(array $notas): float {
    return count($notas) ? array_sum($notas) / count($notas) : 0.0;
}
function situacao_presenca(float $frequencia): string {
    return ($frequencia >= MIN_FREQ) ? 'Apta' : 'Em risco';
}
function status_final(array $aluno): string {
    $media = calcular_media($aluno['notas']);
    $freq = $aluno['frequencia'];
    if ($media >= MIN_MEDIA && $freq >= MIN_FREQ) return 'Aprovado';
    if ($freq < MIN_FREQ) return 'Reprovado por falta';
    return 'Reprovado por nota';
}
function clean($v) {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

/* ---------- VARIÁVEIS GERAIS ---------- */
$messages = [];
$logged_in_as = $_SESSION['logged_in_as'] ?? null;
$login_username = '';
$escolaAtual = $_SESSION['escola'];
$turma = $_SESSION['escolas'][$escolaAtual] ?? [];

/* ---------- TRATAMENTO DE FORMULÁRIOS ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // LOGIN
    if ($_POST['action'] === 'login') {
        $login_username = $_POST['username'] ?? '';
        $login_password = $_POST['password'] ?? '';
        if ($login_username === '' || $login_password === '') {
            $messages[] = ['type' => 'error', 'text' => 'Preencha usuário e senha.'];
        } elseif ($login_username === ADMIN_USER && $login_password === ADMIN_PASS) {
            $_SESSION['logged_in_as'] = 'admin';
            $logged_in_as = 'admin';
            $messages[] = ['type' => 'success', 'text' => 'Logado como administrador.'];
        } elseif ($login_username === STUDENT_USER && $login_password === STUDENT_PASS) {
            $_SESSION['logged_in_as'] = 'aluno';
            $logged_in_as = 'aluno';
            $messages[] = ['type' => 'success', 'text' => 'Logado como aluno.'];
        } else {
            $messages[] = ['type' => 'error', 'text' => 'Usuário ou senha incorretos.'];
        }
    }

    // LOGOUT
    if ($_POST['action'] === 'logout') {
        unset($_SESSION['logged_in_as']);
        $logged_in_as = null;
        $messages[] = ['type' => 'success', 'text' => 'Desconectado com sucesso.'];
    }

    // SALVAR ESCOLA
    if ($_POST['action'] === 'salvar_escola') {
        $nome_escola = strtoupper(clean($_POST['nome_escola'] ?? ''));
        if ($nome_escola === '') {
            $messages[] = ['type' => 'error', 'text' => 'Nome da escola não pode ficar vazio.'];
        } else {
            if (!isset($_SESSION['escolas'][$nome_escola])) {
                $_SESSION['escolas'][$nome_escola] = [];
            }
            $_SESSION['escola'] = $nome_escola;
            $messages[] = ['type' => 'success', 'text' => "Escola ativa: {$nome_escola}"];
        }
    }

    // ADICIONAR ALUNO
    if ($_POST['action'] === 'adicionar_aluno') {
        $nome = clean($_POST['nome'] ?? '');
        $n1 = $_POST['n1'] ?? '';
        $n2 = $_POST['n2'] ?? '';
        $n3 = $_POST['n3'] ?? '';
        $freq = $_POST['frequencia'] ?? '';

        if ($nome === '' || $n1 === '' || $n2 === '' || $n3 === '' || $freq === '') {
            $messages[] = ['type' => 'error', 'text' => 'Preencha todos os campos do cadastro.'];
        } else {
            $notas = [floatval($n1), floatval($n2), floatval($n3)];
            $freqf = floatval($freq);

            $_SESSION['escolas'][$_SESSION['escola']][] = [
                'nome' => $nome,
                'notas' => $notas,
                'frequencia' => $freqf
            ];
            $messages[] = ['type' => 'success', 'text' => "Aluno {$nome} adicionado à escola {$_SESSION['escola']}."];
        }
    }

    // REMOVER ALUNO
    if ($_POST['action'] === 'remover_aluno' && isset($_POST['idx'])) {
        $idx = intval($_POST['idx']);
        $escolaAtual = $_SESSION['escola'];
        if (isset($_SESSION['escolas'][$escolaAtual][$idx])) {
            $removed = $_SESSION['escolas'][$escolaAtual][$idx]['nome'];
            array_splice($_SESSION['escolas'][$escolaAtual], $idx, 1);
            $messages[] = ['type' => 'success', 'text' => "Aluno {$removed} removido da escola {$escolaAtual}."];
        } else {
            $messages[] = ['type' => 'error', 'text' => "Aluno não encontrado para remoção."];
        }
    }

    // CONSULTAR DADOS DO ALUNO
    if ($_POST['action'] === 'buscar_meus_dados') {
        $busca = clean($_POST['busca_nome'] ?? '');
        $found = null;
        foreach ($_SESSION['escolas'][$_SESSION['escola']] as $aluno) {
            if (mb_strtolower($aluno['nome']) === mb_strtolower($busca)) {
                $found = $aluno;
                break;
            }
        }
        if ($found) {
            $_SESSION['consulta_aluno'] = $found;
            $messages[] = ['type' => 'success', 'text' => "Dados encontrados para {$found['nome']}."];
        } else {
            $_SESSION['consulta_aluno'] = null;
            $messages[] = ['type' => 'error', 'text' => "Aluno não encontrado na escola atual."];
        }
    }

    // Atualiza turma para refletir as mudanças
    $turma = $_SESSION['escolas'][$_SESSION['escola']] ?? [];
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title><?= SYSTEM_NAME ?> - v<?= VERSION ?></title>
<style>
  :root{
    --bg:#0f172a;--card:#0b1220;--accent:#0066cc;--muted:#94a3b8;
    --accent-2:#00c4a7;--radius:12px;--glass: rgba(255,255,255,0.03);
  }
  *{box-sizing:border-box;font-family:Inter,system-ui,Segoe UI,Roboto,Arial;}
  body{margin:0;background:linear-gradient(180deg,#071127 0%, #0b1630 100%);
  color:#e6eef8;min-height:100vh;display:flex;align-items:flex-start;justify-content:center;padding:36px;}
  .container{width:100%;max-width:1100px}
  header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
  .logo{width:56px;height:56px;border-radius:12px;background:linear-gradient(135deg,var(--accent),var(--accent-2));
  display:flex;align-items:center;justify-content:center;font-weight:700;color:white;box-shadow:0 8px 24px rgba(0,0,0,0.5)}
  main{display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start}
  .card{background:var(--card);padding:18px;border-radius:12px;box-shadow:0 6px 30px rgba(2,6,23,0.6);
  backdrop-filter: blur(6px);border:1px solid rgba(255,255,255,0.02)}
  label{display:block;font-size:13px;color:var(--muted);margin-bottom:6px}
  input,select{width:100%;padding:10px;border-radius:8px;border:1px solid rgba(255,255,255,0.04);background:var(--glass);color:inherit;}
  .btn{padding:10px 14px;border-radius:10px;background:var(--accent);color:#fff;font-weight:600;border:none;cursor:pointer}
  .small-btn{padding:6px 8px;border-radius:8px;border:1px solid rgba(255,255,255,0.04);background:transparent;color:var(--muted);cursor:pointer}
  .msg{padding:10px;border-radius:8px;margin-bottom:8px}
  .msg.error{background:rgba(255,50,50,0.08);color:#ffb3b3;}
  .msg.success{background:rgba(0,200,120,0.06);color:#bff3d6;}
  table{width:100%;border-collapse:collapse;margin-top:12px}
  th,td{padding:10px;border-bottom:1px dashed rgba(255,255,255,0.03);text-align:left;font-size:14px}
  .chip{padding:6px 8px;border-radius:999px;font-size:12px}
  .chip.ok{background:rgba(0,200,120,0.08);color:#bff3d6;}
  .chip.warn{background:rgba(255,200,0,0.06);color:#ffefc2;}
  .chip.bad{background:rgba(255,80,80,0.06);color:#ffb3b3;}
  @media (max-width:900px){main{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
  <header>
    <div class="brand">
      <div class="logo">🏫</div>
      <div>
        <h1><?= SYSTEM_NAME ?></h1>
        <p class="lead">Sistema escolar com múltiplas escolas</p>
      </div>
    </div>
    <div class="right-area">
      <small>Escola: <strong><?= $_SESSION['escola'] ?: '— não definida —' ?></strong></small>
      <?php if ($logged_in_as): ?>
        <form method="post" style="display:inline;margin-left:10px;">
          <input type="hidden" name="action" value="logout" />
          <button class="small-btn" type="submit">Sair (<?= clean($logged_in_as) ?>)</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <main>
    <aside class="card login">
      <h3>Login</h3>
      <div class="messages">
        <?php foreach ($messages as $m): ?>
          <div class="msg <?= $m['type'] ?>"><?= clean($m['text']) ?></div>
        <?php endforeach; ?>
      </div>

      <?php if (!$logged_in_as): ?>
        <form method="post">
          <input type="hidden" name="action" value="login" />
          <label>Usuário</label><input type="text" name="username" value="<?= clean($login_username) ?>" />
          <label>Senha</label><input type="password" name="password" />
          <button class="btn" type="submit">Entrar</button>
          <small>Admin: admin/admin123 | Aluno: aluno/aluno123</small>
        </form>
      <?php else: ?>
        <p>Conectado como: <strong><?= clean($logged_in_as) ?></strong></p>
        <form method="post" style="margin-top:12px">
          <input type="hidden" name="action" value="salvar_escola" />
          <label>Escolher / criar escola</label>
          <select name="nome_escola" onchange="this.form.submit()">
            <?php foreach ($_SESSION['escolas'] as $nome => $dados): ?>
              <option value="<?= htmlspecialchars($nome) ?>" <?= ($_SESSION['escola'] === $nome) ? 'selected' : '' ?>><?= htmlspecialchars($nome) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="nome_escola" placeholder="Ou digite nova escola" />
          <button class="btn" type="submit">Salvar</button>
        </form>
      <?php endif; ?>
    </aside>

    <section class="card">
      <h3>Painel</h3>

      <?php if (!$logged_in_as): ?>
        <p>Faça login para acessar as turmas e cadastros.</p>

      <?php elseif ($logged_in_as === 'admin'): ?>
        <h4>Cadastro de Alunos — <?= $_SESSION['escola'] ?></h4>
        <form method="post">
          <input type="hidden" name="action" value="adicionar_aluno" />
          <label>Nome</label><input type="text" name="nome" />
          <div style="display:flex;gap:8px">
            <input type="number" step="0.1" name="n1" placeholder="Nota 1" />
            <input type="number" step="0.1" name="n2" placeholder="Nota 2" />
            <input type="number" step="0.1" name="n3" placeholder="Nota 3" />
          </div>
          <label>Frequência (%)</label><input type="number" step="0.1" name="frequencia" />
          <button class="btn" type="submit">Adicionar</button>
        </form>

        <h4>Relatório</h4>
        <?php if (empty($turma)): ?>
          <p>Nenhum aluno na escola atual.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>#</th><th>Nome</th><th>Notas</th><th>Média</th><th>Freq.</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
              <?php foreach ($turma as $i=>$al): 
                $media = number_format(calcular_media($al['notas']),2,',','.');
                $status = status_final($al); ?>
                <tr>
                  <td><?= $i+1 ?></td>
                  <td><?= clean($al['nome']) ?></td>
                  <td><?= implode(' | ', $al['notas']) ?></td>
                  <td><?= $media ?></td>
                  <td><?= $al['frequencia'] ?>%</td>
                  <td>
                    <?php if (strpos($status,'Aprov')!==false): ?><span class="chip ok"><?= $status ?></span>
                    <?php elseif (strpos($status,'falta')!==false): ?><span class="chip bad"><?= $status ?></span>
                    <?php else: ?><span class="chip warn"><?= $status ?></span><?php endif; ?>
                  </td>
                  <td>
                    <form method="post" style="display:inline">
                      <input type="hidden" name="action" value="remover_aluno" />
                      <input type="hidden" name="idx" value="<?= $i ?>" />
                      <button class="small-btn" type="submit">Remover</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

      <?php elseif ($logged_in_as === 'aluno'): ?>
        <h4>Consulta — <?= $_SESSION['escola'] ?></h4>
        <form method="post">
          <input type="hidden" name="action" value="buscar_meus_dados" />
          <label>Digite seu nome completo</label>
          <input type="text" name="busca_nome" />
          <button class="btn" type="submit">Buscar</button>
        </form>

        <?php if (!empty($_SESSION['consulta_aluno'])):
          $me=$_SESSION['consulta_aluno'];
          $media_me=number_format(calcular_media($me['notas']),2,',','.');
          $status_me=status_final($me); ?>
          <div style="margin-top:10px">
            <h4><?= clean($me['nome']) ?></h4>
            <p>Notas: <?= implode(' | ', $me['notas']) ?></p>
            <p>Média: <strong><?= $media_me ?></strong></p>
            <p>Frequência: <strong><?= $me['frequencia'] ?>%</strong></p>
            <p>Status:
<p>Status:
  <?php if (strpos($status_me, 'Aprov') !== false): ?>
    <span class="chip ok"><?= $status_me ?></span>
  <?php elseif (strpos($status_me, 'falta') !== false): ?>
    <span class="chip bad"><?= $status_me ?></span>
  <?php else: ?>
    <span class="chip warn"><?= $status_me ?></span>
  <?php endif; ?>
</p>
</div>
<?php endif; ?>
<?php endif; ?>
</section>
</main>
</div>
</body>
</html>