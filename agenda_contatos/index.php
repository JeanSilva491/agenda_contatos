<?php
// ─────────────────────────────────────────────
//  cadastrar.php  —  Agenda de Contatos
//  Requer: conexao.php (fornece $conn mysqli)
// ─────────────────────────────────────────────
require_once "conexao.php";
session_start();

if (!isset($_SESSION['logado'])) {
    header("Location: index.php");
    exit();
}

// ═══════════════════════════════════════════
//  CLASSES — Camada de Domínio
// ═══════════════════════════════════════════

class Contato
{
    private int    $id;
    private string $nome;
    private string $sobrenome;
    private string $telefone;

    public function __construct(string $nome, string $sobrenome, string $telefone, int $id = 0)
    {
        $this->id        = $id;
        $this->nome      = trim($nome);
        $this->sobrenome = trim($sobrenome);
        $this->telefone  = $telefone;
    }

    public function getId(): int            { return $this->id; }
    public function getNome(): string       { return $this->nome; }
    public function getSobrenome(): string  { return $this->sobrenome; }
    public function getTelefone(): string   { return $this->telefone; }
    public function getNomeCompleto(): string { return "{$this->nome} {$this->sobrenome}"; }

    public function getIniciais(): string
    {
        return strtoupper(
            mb_substr($this->nome, 0, 1) .
            mb_substr($this->sobrenome, 0, 1)
        );
    }
}

// ───────────────────────────────────────────

class ContatoValidator
{
    private array $erros = [];

    public function validar(string $nome, string $sobrenome, string $telefone): bool
    {
        $this->erros = [];

        if (strlen(trim($nome)) < 2)
            $this->erros['nome'] = 'Nome deve ter ao menos 2 caracteres.';

        if (strlen(trim($sobrenome)) < 2)
            $this->erros['sobrenome'] = 'Sobrenome deve ter ao menos 2 caracteres.';

        $digits = preg_replace('/\D/', '', $telefone);
        if (strlen($digits) < 10 || strlen($digits) > 11)
            $this->erros['telefone'] = 'Telefone inválido. Use DDD + número (10 ou 11 dígitos).';

        return empty($this->erros);
    }

    public function getErros(): array           { return $this->erros; }
    public function getErro(string $c): ?string { return $this->erros[$c] ?? null; }
}

// ───────────────────────────────────────────

class ContatoFormatter
{
    public static function telefone(string $raw): string
    {
        $d = preg_replace('/\D/', '', $raw);
        if (strlen($d) === 11)
            return sprintf('(%s) %s-%s', substr($d,0,2), substr($d,2,5), substr($d,7));
        if (strlen($d) === 10)
            return sprintf('(%s) %s-%s', substr($d,0,2), substr($d,2,4), substr($d,6));
        return $raw;
    }
}

// ───────────────────────────────────────────

class ContatoRepositorio
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Insere no banco e retorna o Contato com id gerado */
    public function salvar(Contato $c): Contato
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO contatos (nome, sobrenome, telefone) VALUES (?, ?, ?)"
        );
        $nome      = $c->getNome();
        $sobrenome = $c->getSobrenome();
        $telefone  = $c->getTelefone();
        $stmt->bind_param("sss", $nome, $sobrenome, $telefone);
        $stmt->execute();
        $novoId = (int) $this->conn->insert_id;
        $stmt->close();

        return new Contato($nome, $sobrenome, $telefone, $novoId);
    }

    /** Remove pelo id */
    public function deletar(int $id): void
    {
        $stmt = $this->conn->prepare("DELETE FROM contatos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    /** Lista todos ordenados do mais recente */
    public function listar(): array
    {
        $result   = $this->conn->query(
            "SELECT id, nome, sobrenome, telefone FROM contatos ORDER BY id DESC"
        );
        $contatos = [];
        while ($row = $result->fetch_assoc()) {
            $contatos[] = new Contato(
                $row['nome'],
                $row['sobrenome'],
                $row['telefone'],
                (int) $row['id']
            );
        }
        return $contatos;
    }

    public function total(): int
    {
        $r = $this->conn->query("SELECT COUNT(*) AS total FROM contatos");
        return (int) $r->fetch_assoc()['total'];
    }
}

// ───────────────────────────────────────────

class ContatoController
{
    private ContatoRepositorio $repo;
    private ContatoValidator   $validator;
    private array              $mensagem = [];

    public function __construct(mysqli $conn)
    {
        $this->repo      = new ContatoRepositorio($conn);
        $this->validator = new ContatoValidator();
    }

    public function processar(): void
    {
        $acao = $_POST['acao'] ?? $_GET['acao'] ?? '';

        if ($acao === 'cadastrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->cadastrar();
        }

        if ($acao === 'deletar' && isset($_GET['id'])) {
            $this->repo->deletar((int) $_GET['id']);
            $this->mensagem = ['tipo' => 'ok', 'texto' => 'Contato removido.'];
        }
    }

    private function cadastrar(): void
    {
        $nome      = $_POST['nome']      ?? '';
        $sobrenome = $_POST['sobrenome'] ?? '';
        $telefone  = $_POST['telefone']  ?? '';

        if ($this->validator->validar($nome, $sobrenome, $telefone)) {
            $tel = ContatoFormatter::telefone($telefone);
            $this->repo->salvar(new Contato($nome, $sobrenome, $tel));
            $this->mensagem = ['tipo' => 'ok', 'texto' => 'Contato cadastrado com sucesso!'];
        } else {
            $this->mensagem = ['tipo' => 'erro', 'texto' => 'Corrija os campos destacados.'];
        }
    }

    public function getContatos(): array        { return $this->repo->listar(); }
    public function getTotal(): int             { return $this->repo->total(); }
    public function getMensagem(): array        { return $this->mensagem; }
    public function getErros(): array           { return $this->validator->getErros(); }
    public function getErro(string $c): ?string { return $this->validator->getErro($c); }
}

// ═══════════════════════════════════════════
//  BOOTSTRAP
// ═══════════════════════════════════════════

// $conn vem de conexao.php
$ctrl = new ContatoController($conn);
$ctrl->processar();

$contatos = $ctrl->getContatos();
$msg      = $ctrl->getMensagem();

// Helpers de saída segura
function e(string $s): string      { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function old(string $campo): string { return e($_POST[$campo] ?? ''); }

// Paleta de avatares
$paleta = ['#C084FC','#60A5FA','#34D399','#F87171','#FBBF24','#A78BFA','#38BDF8','#FB923C'];
function avatarCor(int $id): string {
    global $paleta;
    return $paleta[$id % count($paleta)];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agenda de Contatos</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="wrapper">

  <!-- ── Header ── -->
  <header>
    <div class="logo">📒</div>
    <div>
      <h1>Agenda de Contatos</h1>
      <p>Bem-vindo, <?= e($_SESSION['usuario'] ?? 'usuário') ?></p>
    </div>
    <span class="badge-total">
      <?= $ctrl->getTotal() ?> contato<?= $ctrl->getTotal() !== 1 ? 's' : '' ?>
    </span>
    <a href="logout.php" class="btn-logout">Sair</a>
  </header>

  <!-- ── Mensagem de retorno ── -->
  <?php if (!empty($msg)): ?>
    <div class="msg <?= e($msg['tipo']) ?>">
      <?= $msg['tipo'] === 'ok' ? '✔' : '✖' ?>
      <?= e($msg['texto']) ?>
    </div>
  <?php endif; ?>

  <!-- ── Formulário ── -->
  <div class="form-card">
    <h2>Novo Contato</h2>
    <form method="POST" action="index.php" novalidate>
      <input type="hidden" name="acao" value="cadastrar">

      <div class="row">
        <!-- Nome -->
        <div class="field">
          <label for="nome">Nome</label>
          <input
            type="text" id="nome" name="nome"
            placeholder="Ex: João"
            value="<?= old('nome') ?>"
            class="<?= $ctrl->getErro('nome') ? 'erro' : '' ?>"
            autocomplete="given-name"
          >
          <?php if ($e = $ctrl->getErro('nome')): ?>
            <div class="erro-msg">⚠ <?= e($e) ?></div>
          <?php endif; ?>
        </div>

        <!-- Sobrenome -->
        <div class="field">
          <label for="sobrenome">Sobrenome</label>
          <input
            type="text" id="sobrenome" name="sobrenome"
            placeholder="Ex: Silva"
            value="<?= old('sobrenome') ?>"
            class="<?= $ctrl->getErro('sobrenome') ? 'erro' : '' ?>"
            autocomplete="family-name"
          >
          <?php if ($e = $ctrl->getErro('sobrenome')): ?>
            <div class="erro-msg">⚠ <?= e($e) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Telefone -->
      <div class="field">
        <label for="telefone">Telefone</label>
        <div class="phone-wrap">
          <span class="phone-icon">📞</span>
          <input
            type="tel" id="telefone" name="telefone"
            placeholder="(11) 99999-9999"
            value="<?= old('telefone') ?>"
            class="<?= $ctrl->getErro('telefone') ? 'erro' : '' ?>"
            autocomplete="tel"
          >
        </div>
        <?php if ($e = $ctrl->getErro('telefone')): ?>
          <div class="erro-msg">⚠ <?= e($e) ?></div>
        <?php endif; ?>
      </div>

      <button type="submit">Cadastrar contato</button>
    </form>
  </div>

  <!-- ── Lista de contatos ── -->
  <div class="list-card">
    <h2>Contatos cadastrados</h2>

    <!-- Busca local (JS) -->
    <div class="search-wrap">
      <span class="search-icon">🔍</span>
      <input type="text" id="busca" placeholder="Filtrar contatos…">
    </div>

    <?php if (empty($contatos)): ?>
      <div class="empty">
        <span>📭</span>
        Nenhum contato ainda.
      </div>
    <?php else: ?>
      <div id="lista-contatos">
        <?php foreach ($contatos as $c): ?>
          <div class="contact-item" data-nome="<?= e(strtolower($c->getNomeCompleto())) ?>">
            <div class="avatar" style="background:<?= avatarCor($c->getId()) ?>">
              <?= e($c->getIniciais()) ?>
            </div>
            <div class="contact-info">
              <div class="name"><?= e($c->getNomeCompleto()) ?></div>
              <div class="phone"><?= e($c->getTelefone()) ?></div>
            </div>
            <!-- Botão deletar -->
            <form method="GET" action="index.php"
                  onsubmit="return confirm('Remover <?= e(addslashes($c->getNomeCompleto())) ?>?')">
              <input type="hidden" name="acao" value="deletar">
              <input type="hidden" name="id"   value="<?= $c->getId() ?>">
              <button type="submit" class="btn-delete" title="Remover">🗑</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div><!-- /.wrapper -->

<script>
// ── Máscara de telefone ──────────────────────
document.getElementById('telefone')?.addEventListener('input', function () {
  let v = this.value.replace(/\D/g, '').slice(0, 11);
  if      (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
  else if (v.length >  6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
  else if (v.length >  2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
  else if (v.length >  0) v = v.replace(/^(\d*)/, '($1');
  this.value = v;
});

// ── Filtro local de contatos ─────────────────
document.getElementById('busca')?.addEventListener('input', function () {
  const termo = this.value.toLowerCase().trim();
  document.querySelectorAll('#lista-contatos .contact-item').forEach(item => {
    item.style.display = item.dataset.nome.includes(termo) ? '' : 'none';
  });
});
</script>

</body>
</html>
