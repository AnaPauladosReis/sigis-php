// Cenario 5 (documento GERSC): geracao do termo de doacao.
const { test, expect } = require('@playwright/test');
const { login, realizarDoacao, ultimoNumeroTermoDoAno } = require('./helpers');

test('gera o termo com numero sequencial "NNN/AAAA" e os dados corretos da doacao', async ({ page }) => {
  await login(page);

  const ano = String(new Date().getFullYear());
  const ultimoAntes = await ultimoNumeroTermoDoAno(page, ano);

  const { termoNumero } = await realizarDoacao(page, {
    instituicao: 'Creche Pequenos Passos',
    item: 'Toalhas de Mesa',
    quantidade: 4,
  });

  expect(termoNumero).toBe(String(ultimoAntes + 1).padStart(3, '0') + '/' + ano);

  // a pagina do termo recem-gerado mostra a instituicao e o item corretos.
  await expect(page.locator('.termo-inst-nome')).toHaveText('Creche Pequenos Passos');
  const linhaItem = page.locator('.termo-table tbody tr', { hasText: 'Toalhas de Mesa' });
  await expect(linhaItem).toContainText('4');
});
