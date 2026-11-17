// Cenario 4 (documento GERSC): calculo das vidas impactadas (quantidade x multiplicador do item).
const { test, expect } = require('@playwright/test');
const { login, realizarDoacao } = require('./helpers');

test('calcula as vidas impactadas como quantidade vezes multiplicador do item', async ({ page }) => {
  await login(page);

  const quantidade = 3;
  const { multiplicador, vidasPreview, termoNumero } = await realizarDoacao(page, {
    instituicao: 'Lar dos Idosos São José',
    item: 'Bolsas',
    quantidade,
  });

  const vidasEsperadas = Math.round(quantidade * multiplicador * 10) / 10;
  expect(vidasPreview).toBeCloseTo(vidasEsperadas, 1);

  // confirma que o valor persistido (mostrado no termo, arredondado sem casas decimais) bate com o calculado na revisao.
  await expect(page.getByText('Quantidade de pessoas impactadas')).toBeVisible();
  const vidasTermoTexto = await page.locator('tr', { hasText: 'Quantidade de pessoas impactadas' }).locator('td').innerText();
  const vidasTermo = parseFloat(vidasTermoTexto.replace(/\./g, '').replace(',', '.'));
  expect(vidasTermo).toBeCloseTo(vidasEsperadas, 0);
  expect(termoNumero).toMatch(/^\d{3}\/\d{4}$/);
});
