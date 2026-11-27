# ServPanel — Field Service & OS / Laravel

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

Field service em Laravel 11 + Filament v3. Ordens de serviço com itens (repeater) e ação concluir OS, técnicos, clientes e equipamentos (relation managers), com widgets de OS por status.

## Destaques

- Ordens de serviço com itens (repeater)
- Técnicos, clientes e equipamentos
- Ação condicional "Concluir OS"
- Relation managers (jobs/assets)
- Widgets: OS por status, técnicos

## Telas em destaque

- Dashboard: KPIs e widgets
- CRUD: Forms, tabelas, filtros
- Detalhes: Infolist + relation managers

## Stack

- Laravel 11
- PHP 8.4
- Filament v3
- Livewire
- Alpine.js
- Tailwind CSS 4
- Vite

## Requisitos

- PHP 8.2 ou mais novo, com Composer
- Node.js 20 ou mais novo, com npm
- MySQL/MariaDB, ou SQLite para rodar rápido localmente

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

O `.env.example` aponta para MySQL. Crie o banco e preencha as variáveis `DB_*` antes do migrate, ou troque para SQLite com `DB_CONNECTION=sqlite` removendo as outras linhas `DB_*` (o arquivo `database/database.sqlite` já vem no repositório).

Durante o desenvolvimento, use `npm run dev` no lugar de `npm run build` para ter hot reload dos assets.

Conta de demonstração:

- `admin@example.com` / `password`

## Estrutura do projeto

```
app/
├── Filament/  Auth, Pages, Resources, Widgets
├── Http/  Controllers
├── Models/
├── Providers/  Filament
resources/  css/, js/, views/
routes/  console.php, web.php
```

## Outras tecnologias

Este template também existe em outras 4 tecnologias. Todas são gratuitas:

- React 19: https://github.com/danilo62x/fieldservice-admin-react
- Vue 3: https://github.com/danilo62x/fieldservice-admin-vue3
- Angular 19: https://github.com/danilo62x/fieldservice-admin-angular
- HTML estático: https://github.com/danilo62x/fieldservice-admin-html

Mais templates gratuitos (painéis admin, sistemas por segmento e apps Flutter): https://github.com/danilo62x?tab=repositories

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
