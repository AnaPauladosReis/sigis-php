<?php
/**
 * Move o saldo de um item em estoque de forma atomica: o saldo minimo (0) e
 * verificado no proprio UPDATE, nao numa leitura anterior, para que duas
 * movimentacoes concorrentes nao deixem o saldo negativo (RN015). Toda
 * chamada grava uma linha em movimentacoes, com o saldo resultante.
 */
function estoque_movimentar(PDO $pdo, int $itemId, float $delta, string $tipo, ?string $refTipo = null, ?int $refId = null, ?string $motivo = null): void {
    $stmt = $pdo->prepare('UPDATE estoque SET saldo = saldo + ? WHERE item_id = ? AND saldo + ? >= 0');
    $stmt->execute(array($delta, $itemId, $delta));
    if ($stmt->rowCount() === 0) {
        throw new RuntimeException('Saldo insuficiente em estoque para o item ' . $itemId . '.');
    }

    $stmt = $pdo->prepare('SELECT saldo FROM estoque WHERE item_id = ?');
    $stmt->execute(array($itemId));
    $saldoApos = (float)$stmt->fetchColumn();

    $usuarioId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $stmt = $pdo->prepare('INSERT INTO movimentacoes (item_id, tipo, quantidade, saldo_apos, ref_tipo, ref_id, motivo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($itemId, $tipo, $delta, $saldoApos, $refTipo, $refId, $motivo, $usuarioId));
}
