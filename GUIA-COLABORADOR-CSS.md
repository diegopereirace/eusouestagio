# Onboarding — Frontend / CSS · Eu Sou Estágio

Guia padronizado para quem entra focado em **estilização e padronização visual**.

| Item | Valor |
|------|--------|
| Repositório | https://github.com/diegopereirace/eusouestagio.git |
| Plataforma | Drupal 11 (tema Twig + CSS) |
| Branch de trabalho | `feat/ajustes-estilo` |
| Site local | http://localhost:8082 |
| Tema | `themes/custom/default` (subtema do Bootstrap Barrio) |
| Stack local | Docker Compose (`drupal` + PostgreSQL 16) |

Ambiente local roda **só com Docker**. Não é necessário instalar PHP, Composer nem PostgreSQL na máquina.

---

## 1. Pré-requisitos

| # | Ferramenta | Uso |
|---|------------|-----|
| 1 | Git | Código e branch |
| 2 | [Docker Desktop](https://www.docker.com/products/docker-desktop/) | Site + banco (status *Running*) |
| 3 | [Node.js ≥ 20](https://nodejs.org/) | Build/watch do CSS/JS do tema |

---

## 2. Primeiro acesso (checklist)

```text
[ ] Clonar o repositório
[ ] Checkout em feat/ajustes-estilo
[ ] Confirmar _db/dump_vps.sql presente
[ ] .env local: gerado pelo dev-up a partir de .env.example (ou recebido fora do Git)
[ ] Docker Desktop Running
[ ] Subir com dev-up.bat (ou .\dev-up.ps1)
[ ] Abrir http://localhost:8082
[ ] npm install + npm run watch no tema
```

### 2.1 Clonar e entrar no branch correto

```bash
git clone https://github.com/diegopereirace/eusouestagio.git EuSouEstagio
cd EuSouEstagio
git fetch origin
git checkout feat/ajustes-estilo
```

Confirme:

```bash
git branch --show-current
# esperado: feat/ajustes-estilo
```

> Trabalhe **sempre** neste branch. Não use `main`/`master` para editar CSS desta entrega, salvo orientação do time.

### 2.2 Arquivo `.env` (fora do Git)

O `.env` **nunca** entra no Git (já está no `.gitignore`). O que o repositório versiona é só o template `.env.example`.

Para o **ambiente local de CSS**, o conteúdo esperado é o do `.env.example`:

```env
DRUPAL_HTTP_PORT=8082
POSTGRES_DB=drupal
POSTGRES_USER=drupal
POSTGRES_PASSWORD=drupal
POSTGRES_PORT=5433
```

| Quem | O que fazer |
|------|-------------|
| Novo membro | Não precisa receber `.env` por chat se for só o local padrão: o `dev-up` copia `.env.example` → `.env` sozinho |
| Mentor (valores customizados) | Se alguém no time usa portas/senhas diferentes do example, envie o arquivo **por canal privado** (1Password, WhatsApp, e-mail interno) — **nunca** commit, PR ou issue |

Conferir que não está staged:

```bash
git status --ignored
# .env deve aparecer como ignored, nunca como "new file" / staged
```

Se o mentor mandar um `.env` pronto: salvar na **raiz do repo** (ao lado do `docker-compose.yml`), com o nome exatamente `.env`, e só então rodar o `dev-up`.

> Credenciais de **produção** (VPS, SMTP, reCAPTCHA, SSH) **não** fazem parte deste onboarding de CSS e não devem ser compartilhadas neste fluxo.

### 2.3 Subir o ambiente (Windows)

1. Duplo clique em `dev-up.bat`  
   (ou no PowerShell: `.\dev-up.ps1`)
2. Espere a mensagem **Pronto.**
3. Abra http://localhost:8082

Na primeira execução o script:

- cria `.env` a partir de `.env.example` (se ainda não existir)
- cria `sites/default/settings.php` (não versionado)
- sobe os containers `eusouestagio-drupal` + `eusouestagio-postgres`
- importa `_db/dump_vps.sql` se o banco estiver vazio
- limpa o cache Drupal (`drush cr`)
- deixa o CAPTCHA **desligado** no local

Parar: `dev-down.bat` ou `.\dev-down.ps1`.

Atalho curto: `COMECE-AQUI-WINDOWS.txt`.

### 2.4 Banco de dados (dump)

Arquivo canônico do setup:

```text
_db/dump_vps.sql
```

O `dev-up` **só importa** se o Postgres local estiver vazio. Para recomeçar do zero:

```powershell
docker compose down -v
.\dev-up.ps1
```

`-v` apaga o volume do Postgres — use só quando quiser resetar o banco.

---

## 3. Drupal em 2 minutos (visão front)

O portal **não é SPA**. O HTML vem de templates **Twig**; CSS/JS entram via **libraries** do tema.

```text
themes/custom/default/          ← seu espaço de trabalho
  src/css/                      ← editar CSS aqui (fonte)
  src/js/                       ← editar JS do tema aqui (fonte)
  dist/css/ e dist/js/          ← gerados pelo Vite (não editar na mão)
  default.libraries.yml         ← declara o que o Drupal carrega
  templates/                    ← Twig; attach_library('default/...')
  assets/images/                ← imagens usadas no CSS
  default.breakpoints.yml       ← breakpoints oficiais (px)
  fonts/                        ← Poppins / Inter (self-hosted)

themes/contrib/bootstrap_barrio/  ← base do tema (não editar)
core/ e vendor/                   ← proibido alterar
modules/custom/                   ← backend (fora do escopo CSS, sem combinar)
```

Fluxo de carregamento:

1. Twig chama `{{ attach_library('default/nome') }}`
2. `default.libraries.yml` aponta para arquivos em `dist/`
3. O browser recebe o CSS/JS (em produção o Drupal ainda agrega com preprocess)

---

## 4. Pipeline CSS/JS (ferramentas)

Tudo acontece em `themes/custom/default/`.

| Ferramenta | Função |
|------------|--------|
| **Vite 6** | Compila `src/` → `dist/` (multi-entry; preserva paths) |
| **Sass** | Disponível no pipeline (arquivos `.scss` são aceitos); hoje a maior parte do tema está em **CSS** |
| **PostCSS + cssnano** | Dependências do tema; minify CSS em produção via Vite |
| **esbuild** (via Vite) | Minify de JS em produção; source maps no modo watch |

| Comando | Quando usar |
|---------|-------------|
| `npm install` | Primeira vez / após mudança de dependências |
| `npm run watch` (ou `npm run dev`) | Dia a dia: rebuild contínuo, sourcemap, sem minify agressivo |
| `npm run build` | Antes do commit: build de produção (CSS/JS minificados) |

```bash
cd themes/custom/default
npm install
npm run watch
```

Regras:

- Edite **somente** `src/css/` e `src/js/`
- Não edite `dist/` na mão
- Commit inclui **`src/` e `dist/`** (o `dist/` é versionado neste projeto)
- Imagens no CSS: paths root-relative  
  `/themes/custom/default/assets/images/...`
- Não use o `package.json` de `core/` — ele é do Drupal core, não do tema

Detalhe técnico: `specs/060-build-assets-webperf/quickstart.md`.

---

## 5. Padrões de estilo

### 5.1 Tokens de marca

Definidos em `src/css/style.css`:

```css
:root {
  --header-h: 87px;
  --brand-green: #5eb344;
  --brand-navy: #003060;
  --brand-orange: #ff8a22;
  /* feedback / hero, etc. */
}
```

Convenção: tokens **locais** sob o wrapper da página/bloco (ex.: `.sobre-nos`, `.banner-para-empresas-wrapper`).  
Não altere `--brand-orange` global quando a tela precisa do laranja Figma `#FD7B1A` — use variável local.

### 5.2 Tipografia

| Uso | Fonte | Library |
|-----|--------|---------|
| Site (global) | Poppins | `default/fonts_poppins` |
| Contato (títulos) | Inter | `default/fonts_inter` |
| Token H2 Contato | `.ese-section-title` | `ese-section-title.css` |

### 5.3 Breakpoints

Fonte de verdade: `default.breakpoints.yml`

| Uso | Media query |
|-----|-------------|
| Mobile (art direction) | `max-width: 767.98px` |
| Desktop (art direction) | `min-width: 768px` |
| Bootstrap `sm` | `≥ 576px` |
| Bootstrap `md` | `≥ 768px` |
| Bootstrap `lg` | `≥ 992px` |
| Bootstrap `xl` | `≥ 1200px` |
| Bootstrap `xxl` | `≥ 1400px` |

No CSS use `@media` com esses px literais (não há CSS variables de breakpoint).

### 5.4 Organização dos arquivos

| Local | Conteúdo |
|-------|----------|
| `src/css/style.css` | Global, topo, rodapé, utilitários |
| `src/css/*.css` | Um arquivo por bloco/página (ex.: `nossos-diferenciais.css`) |
| `src/css/components/` | Fluxos/UI (login, vagas, cadastro, etc.) |

Prefixos BEM-like por feature: `.nd-*`, `.nm-*`, `.vagas-hero-search`, etc.

### 5.5 Como achar o CSS de uma tela

1. Abra a página → DevTools → veja o arquivo CSS carregado  
2. Ou no Twig: `attach_library('default/...')` → nome em `default.libraries.yml` → path em `dist/` → espelho em `src/`

---

## 6. Cache Drupal (obrigatório para ver CSS)

Com agregação ativa, o Drupal pode servir CSS antigo:

```bash
docker compose exec -T drupal vendor/bin/drush cr
```

DX opcional **só no local** (não commitir):

```bash
docker compose exec -T drupal vendor/bin/drush cset system.performance css.preprocess 0 -y
docker compose exec -T drupal vendor/bin/drush cset system.performance js.preprocess 0 -y
docker compose exec -T drupal vendor/bin/drush cr
```

Em produção o preprocess CSS/JS permanece **ligado**.

---

## 7. Fluxo Git (padronizado)

1. Atualizar o branch: `git pull origin feat/ajustes-estilo`
2. Editar CSS/JS em `src/`
3. Manter `npm run watch` ativo (ou rodar `npm run build` antes do commit)
4. Se a mudança não aparecer: `drush cr` + hard refresh (Ctrl+F5)
5. Commit em **português (pt-BR)**, Conventional Commits:

```text
style: ajusta espaçamento do hero na home
```

6. Push: `git push origin feat/ajustes-estilo`
7. PR a partir de `feat/ajustes-estilo` (base conforme o time)

### Não versionar / não alterar

- `core/`, `vendor/`
- `.env`, `sites/default/settings.php`
- `sites/default/files/` (uploads locais)
- Credenciais e dumps sensíveis sem alinhar com o time
- Alterar `css.preprocess` / `js.preprocess` e exportar isso no Git

---

## 8. Escopo do colaborador

**Dentro do escopo**

- CSS/SCSS e JS visual em `themes/custom/default`
- Padronização visual alinhada ao Figma / tokens do tema
- Ajustes de markup Twig **mínimos** quando necessários ao estilo (combinar com o time)

**Fora do escopo (sem combinar)**

- Módulos em `modules/custom`, hooks de deploy
- `config/sync`, fields, views, block layout no admin
- Alterações em `core/` ou `vendor/`

---

## 9. Comandos úteis

```bash
# Branch
git branch --show-current
git pull origin feat/ajustes-estilo

# Containers
docker compose ps
docker compose logs -f drupal
docker compose exec drupal bash

# Cache
docker compose exec -T drupal vendor/bin/drush cr

# Tema
cd themes/custom/default
npm run watch
npm run build

# Rebuild da imagem Docker (raro; só se Dockerfile mudar)
.\dev-up.ps1 -Rebuild
```

---

## 10. Problemas comuns

| Sintoma | Solução |
|---------|---------|
| Branch errado / CSS “antigo” no Git | `git checkout feat/ajustes-estilo` e `git pull` |
| “Docker não está rodando” | Abrir Docker Desktop e esperar *Running* |
| Porta 8082 ocupada | Fechar o processo ou mudar `DRUPAL_HTTP_PORT` no `.env` |
| Site sobe, CSS não muda | `npm run watch`/`build` + `drush cr` + Ctrl+F5 |
| Banco vazio / site quebrado | Confirmar `_db/dump_vps.sql`; `docker compose down -v` e `.\dev-up.ps1` |
| CAPTCHA no cadastro local | No local fica desligado pelo setup |
| Site não abre após “Pronto.” | Esperar ~20 s e atualizar a página |

---

## 11. Referências rápidas

| Documento | Conteúdo |
|-----------|----------|
| `COMECE-AQUI-WINDOWS.txt` | Subir/parar o Docker em 4 passos |
| `GUIA-COLABORADOR-CSS.md` | Este guia (fonte da verdade do onboarding CSS) |
| `specs/060-build-assets-webperf/quickstart.md` | Pipeline Vite + agregação |
| `specs/046-breakpoints-tema/quickstart.md` | Breakpoints do tema |
| `PRD.md` | Visão do produto (consulta) |
