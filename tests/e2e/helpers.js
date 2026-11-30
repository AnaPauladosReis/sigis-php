// Funcoes compartilhadas pelos cenarios E2E (tarefa 9.3). Login usa o
// usuario administrador seedado por database/schema.sql.

async function login(page) {
  await page.goto('/login.php');
  await page.locator('input[name="email"]').fill('admin@gersc.org.br');
  await page.locator('input[name="senha"]').fill('gersc123');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/dashboard.php');
}

// Percorre o assistente de doacao (instituicao -> item/quantidade -> confirmar)
// e devolve dados uteis para os cenarios de calculo de vidas e geracao do termo.
async function realizarDoacao(page, { instituicao, item, quantidade }) {
  await page.goto('/doacoes.php');

  await page.locator('.inst-card', { hasText: instituicao }).click();
  await page.getByRole('button', { name: 'Continuar' }).click();

  await page.locator('#buscaItem').fill(item);
  const linha = page.locator('#acordeaoItens tr[data-busca="' + item.toLowerCase() + '"]');
  const multiplicadorTexto = await linha.locator('td').nth(3).innerText();
  const multiplicador = parseFloat(multiplicadorTexto.split('/')[0].trim().replace(',', '.'));
  await linha.locator('input[type="number"]').fill(String(quantidade));
  await page.getByRole('button', { name: 'Revisar doação' }).click();

  const vidasPreviewTexto = await page.locator('.summary-box .fs-3').innerText();
  const vidasPreview = parseFloat(vidasPreviewTexto.replace(/\./g, '').replace(',', '.'));

  await page.locator('input[name="data_doacao"]').fill(new Date().toISOString().slice(0, 10));
  await page.getByRole('button', { name: 'Confirmar e Gerar Termo de Doação' }).click();
  await page.waitForURL('**/termo.php?id=*');

  const tituloTexto = await page.locator('.termo-titulo', { hasText: 'N°' }).innerText();
  const termoNumero = tituloTexto.match(/N°\s*(\S+)/)[1];

  return { multiplicador, vidasPreview, termoNumero };
}

/** Le o maior numero de termo ja emitido no ano informado, a partir da listagem de termo.php (0 se nenhum). */
async function ultimoNumeroTermoDoAno(page, ano) {
  await page.goto('/termo.php?data_inicio=' + ano + '-01-01&data_fim=' + ano + '-12-31');
  const numeros = await page.locator('table tbody tr td:first-child').allInnerTexts();
  let ultimo = 0;
  for (const numero of numeros) {
    const m = numero.match(new RegExp('^(\\d+)/' + ano + '$'));
    if (m) { ultimo = Math.max(ultimo, parseInt(m[1], 10)); }
  }
  return ultimo;
}

module.exports = { login, realizarDoacao, ultimoNumeroTermoDoAno };
