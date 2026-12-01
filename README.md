# NOKomputer Pro — Versão PHP

Sistema integrado de Help Desk + IT Asset Management (ITAM)
Reescrito em **PHP puro + HTML + CSS + MySQL**, sem Node.js, npm ou Composer.

---

## Requisitos

- **XAMPP** (Apache + MySQL/MariaDB + PHP 8.0+)
- Navegador moderno (Chrome, Firefox, Edge)

---

## Instalação (3 passos)

### 1. Copie a pasta para o htdocs
```
C:\xampp\htdocs\nokomputer_php\
```

### 2. Crie o banco de dados
1. Inicie o XAMPP (Apache + MySQL)
2. Acesse **http://localhost/phpmyadmin**
3. Crie um banco chamado `nokomputer_php` (collation: `utf8mb4_unicode_ci`)
4. Selecione o banco → clique em **Importar**
5. Importe `database/schema.sql`
6. Importe `database/seeds.sql`

### 3. Acesse o sistema
Abra: **http://localhost/nokomputer_php**

---

## Usuários de Teste

| Perfil        | E-mail                    | Senha      |
|---------------|---------------------------|------------|
| Administrador | admin@nokomputer.com      | password   |
| Técnico       | tecnico@nokomputer.com    | password   |
| Usuário       | usuario@nokomputer.com    | password   |

---

## Regras de Negócio Implementadas

| Regra | Descrição | Arquivo |
|-------|-----------|---------|
| **RN01** | Chamados críticos são auto-atribuídos ao técnico com menos chamados abertos | `modules/chamados/create.php` |
| **RN02** | SLA por prioridade: Crítica 4h, Alta 8h, Média 24h, Baixa 72h + alertas visuais | `modules/sla/index.php` |
| **RN03** | Valida estoque suficiente antes de salvar manutenção | `modules/manutencoes/create.php` |
| **RN04** | Dedução atômica de peças do estoque em transação PDO | `modules/manutencoes/create.php` |
| **RN05** | Alerta preditivo: mais de 3 manutenções em 6 meses | `modules/equipamentos/index.php`, `view.php` |
| **RN06** | Base de conhecimento ordenada por visualizações DESC + auto-incremento | `modules/base_conhecimento/` |

---

## Módulos

| Módulo | Arquivos | Perfis |
|--------|----------|--------|
| Dashboard | `index.php` | Todos |
| Chamados | `index, create, update_status, view, delete` | Todos / Admin+Tec / Admin |
| Equipamentos | `index, create, update, view, delete` | Todos / Admin+Tec / Admin |
| Peças / Estoque | `index, create, update, delete, estoque` | Todos / Admin+Tec / Admin |
| Manutenções | `index, create, view` | Todos / Admin+Tec |
| Base Conhecimento | `index, view, create, update, delete` | Todos / Admin+Tec / Admin |
| Setores | `index, create, update, delete` | Admin |
| Usuários | `index, create, update, delete` | Admin |
| SLA | `index, update` | Admin |
| Relatórios | `index` | Admin+Tec |

---

## Estrutura de Arquivos

```
nokomputer_php/
├── database/
│   ├── schema.sql          # 9 tabelas (InnoDB, utf8mb4)
│   └── seeds.sql           # Dados iniciais de demonstração
├── config/
│   ├── config.php          # Constantes: DB, APP_URL, timezone
│   ├── database.php        # PDO singleton getDB()
│   └── functions.php       # Helpers globais (auth, flash, badges, paginate)
├── includes/
│   ├── header.php          # HTML head + sidebar + topbar
│   └── footer.php          # Fecha layout + JS
├── assets/
│   ├── css/style.css       # Sistema de estilos completo (~20KB)
│   ├── css/login.css       # Estilos da tela de login
│   └── js/app.js           # Sidebar, modais, alertas, peças dinâmicas
├── modules/
│   ├── chamados/           # 5 arquivos
│   ├── equipamentos/       # 5 arquivos
│   ├── pecas/              # 5 arquivos
│   ├── manutencoes/        # 3 arquivos
│   ├── base_conhecimento/  # 5 arquivos
│   ├── setores/            # 4 arquivos
│   ├── usuarios/           # 4 arquivos
│   ├── sla/                # 2 arquivos
│   └── relatorios/         # 1 arquivo
├── index.php               # Dashboard
├── login.php               # Autenticação PHP Sessions
└── logout.php              # Destroy session
```

---

## Tecnologias

- **PHP 8+** — Sessions, PDO, password_hash/verify (bcrypt)
- **MySQL/MariaDB** — 9 tabelas, InnoDB, utf8mb4
- **HTML5 + CSS3** — Sistema de design próprio, responsivo
- **JavaScript Vanilla** — Sidebar, modais, alertas, peças dinâmicas
- **Chart.js 4.x** (CDN) — Dashboard e Relatórios
- **Font Awesome 6.5** (CDN) — Ícones
- **Google Fonts Inter** (CDN) — Tipografia

**Zero dependências de build** — sem npm, sem Composer, sem Webpack.

---

## Configuração (config/config.php)

```php
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');           // XAMPP padrão: sem senha
define('DB_NAME', 'nokomputer_php');
define('APP_URL',  'http://localhost/nokomputer_php');
define('SESSION_TIMEOUT', 7200); // 2 horas
```

---

## Solução de Problemas

| Problema | Solução |
|----------|---------|
| Página em branco | Habilite `display_errors` no php.ini do XAMPP |
| Erro de conexão | Verifique se MySQL está rodando no XAMPP |
| Senha MySQL diferente | Edite `DB_PASS` em `config/config.php` |
| Links quebrados | Verifique se a pasta está em `htdocs/nokomputer_php/` |
| Sem dados | Importe `seeds.sql` após o `schema.sql` |

---

*NOKomputer Pro — Versão PHP | Desenvolvido com PHP 8 + MySQL + XAMPP*
