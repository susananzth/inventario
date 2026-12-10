# Inventario
Sistema de inventario y punto de venta autohospedado, adaptable a distintos tipos de negocio. Incluye catálogo, inventario, ventas/POS, contabilidad, reportes e integración fiscal.

## Stack
- PHP 8.3+, Laravel 13, Livewire 4, Alpine.js, Tailwind CSS
- Monolito modular con DDD ligero (`app/Modules/*`)
- Docker para desarrollo y distribución
- Pest para pruebas

## Instalación
```bash
cp .env.example .env
make up
make artisan cmd="key:generate"
make fresh
```

## Cómo correr las pruebas
```bash
make test
make test-filter f="NombreDelTest"
```

## Licencia
Pendiente de definir.
