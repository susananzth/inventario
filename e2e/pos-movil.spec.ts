import { expect, test } from '@playwright/test';
import { expectAccessible, login, openPos } from './helpers';

test.beforeEach(async ({ page }) => {
    await login(page);
});

test('venta completa desde el teléfono con vuelto', async ({ page }) => {
    await openPos(page);

    await page.getByPlaceholder('Buscar o escanear código…').fill('Laptop');
    await page.getByRole('button', { name: /Laptop HP/ }).click();

    // La barra inferior resume el ticket y permite cobrar con un toque.
    await expect(page.getByText('1 producto')).toBeVisible();
    await page.getByRole('button', { name: 'Cobrar', exact: true }).first().click();

    await page.getByRole('button', { name: 'Exacto' }).click();
    await page.getByLabel('Monto').fill('800');
    await expect(page.getByText('Vuelto a entregar:')).toBeVisible();
    await page.getByRole('button', { name: 'CONFIRMAR VENTA' }).click();

    await expect(page.getByText('Venta registrada.')).toBeVisible();
    await expectAccessible(page);
});

test('alta rápida de un producto que no existe', async ({ page }) => {
    await openPos(page);

    await page.getByPlaceholder('Buscar o escanear código…').fill('Chicle de menta');
    await page.getByRole('button', { name: /Crear «Chicle de menta»/ }).click();
    await page.getByLabel('Precio de venta').fill('0.50');
    await page.getByRole('button', { name: 'Guardar y agregar al ticket' }).click();

    await expect(page.getByText('1 producto')).toBeVisible();
});
