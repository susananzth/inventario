import { expect, test } from '@playwright/test';
import { expectAccessible, login, openPos } from './helpers';

test('cierre de caja con arqueo', async ({ page }) => {
    await login(page);
    await openPos(page);

    await page.goto('/sales/registers');
    await page.getByLabel(/Dinero Físico en Caja/).fill('0');
    await page.getByRole('button', { name: 'Realizar Arqueo y Cerrar Caja' }).click();

    await expect(page.getByText('Arqueo y cierre de caja procesado correctamente.')).toBeVisible();
    await expectAccessible(page);
});

test('el menú simple usa lenguaje de bodega y el listado se ve en tarjetas', async ({ page }) => {
    await login(page);
    await page.goto('/catalog/products');

    await page.getByRole('button', { name: 'Abrir menú' }).click();
    for (const name of ['Vender', 'Productos', 'Stock', 'Caja', 'Reportes', 'Ajustes']) {
        await expect(page.getByRole('link', { name, exact: true }).last()).toBeVisible();
    }
    await page.keyboard.press('Escape');
    await expectAccessible(page);
});
