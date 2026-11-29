# Feature Specification: Hardening VPS, Backups Incrementais e DRP (M7)

**Feature Branch**: `069-hardening-backup-drp`

**Created**: 2026-11-29

**Status**: Draft

**Input**: User description: "Garantir a segurança da infraestrutura (VPS KingHost / Docker / Drupal 11), automatizar backups incrementais criptografados off-site (regra 3-2-1) e documentar o plano de recuperação de desastres (DRP), no escopo do Milestone M7 — Hardening & Go-live."

## Objetivo da análise (continuidade)

Além do hardening, esta feature existe para **garantir recuperação se a hospedagem falhar** — incluindo indisponibilidade prolongada da VPS, perda do disco, exclusão acidental, ransomware, suspensão de conta ou necessidade de subir **outra** máquina (KingHost ou equivalente) do zero.

**Princípio não negociável — VPS ≠ backup gerenciado:** em VPS o PostgreSQL 16 roda sob nossa responsabilidade. **Não** se assume que a KingHost ofereça backup diário/semanal/mensal confiável, testável e restaurável do banco. Qualquer snapshot do provedor (se existir) é **complementar**, nunca a fonte canônica. A fonte canônica MUST ser a esteira automatizada **off-site** deste projeto, com retenção GFS explícita do **dump do banco** (e demais artefatos), independente da sobrevivência da VPS.

## Escopo

### Inclui

- Hardening operacional em três camadas: VPS Linux (KingHost), Docker Compose de produção e Drupal 11 em produção.
- Rotina automatizada **obrigatória** de backup do PostgreSQL 16 (dump lógico diário) + arquivos + configs sensíveis, criptografada e **fora da KingHost**, com retenção GFS **7 diários / 4 semanais / 6 mensais** verificável no repositório off-site — precisamente porque a VPS não garante esse ciclo.
- Capacidade de recuperação após **falha da hospedagem** (VPS inacessível ou irrecuperável): restore a partir do off-site em ambiente novo, sem depender do disco ou do painel da VPS antiga.
- Documentação operacional versionada de hardening e de recuperação (parcial, perda total da VPS e falha/indisponibilidade do provedor), com RPO/RTO explícitos e rotina periódica de teste de restore.
- Scripts shell idempotentes em `scripts/ops/` (`backup.sh`, `restore.sh`, `vps-healthcheck.sh`) com `--dry-run`, template `.env.backup.example`, checklist de hardening e revisão de segurança do Compose de produção.
- Alinhamento ao M7 do `PRD.md` (sem devel em prod, cache, backup, checklist de segurança) sem expor secrets em arquivos versionados.

### Fora

- Execução remota de SSH/comandos na VPS pelo agente de IA (acesso exclusivo do operador humano — regra `estagio-acesso-vps`).
- Dependência exclusiva de backups/snapshots nativos da KingHost como estratégia de DR.
- Migração planejada de marca/provedor como projeto comercial (o runbook de “VPS nova” cobre reconstituição técnica; troca comercial de hospedagem não é escopo de produto).
- Alta disponibilidade multi-região, réplica contínua do Postgres ou clustering.
- Redesign de produto, features editoriais ou mudanças de UI.
- Marketplace de pagamentos, SSO social ou qualquer escopo de produto fora de M7 NFR.
- Commit de `.env`, chaves SSH, tokens ou senhas reais.

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Superfície de ataque da produção reduzida (Priority: P1)

Como operador responsável pelo go-live, quero que a VPS, o stack Docker e o Drupal de produção estejam endurecidos (SSH só por chave, firewall mínimo, Postgres inacessível da internet, módulos de desenvolvimento desativados, HTTPS e headers de segurança) para reduzir risco de invasão, força bruta e vazamento de dados antes do aceite de segurança do M7.

**Why this priority**: Sem hardening, backup e DRP não protegem contra comprometimento ativo; é pré-requisito de go-live.

**Independent Test**: Operador percorre checklist de hardening na VPS atual e valida: login root/senha SSH recusados; portas públicas apenas 80/443/SSH; Postgres não responde de fora; headers HTTPS presentes; devel/devel_php ausentes em produção; healthcheck reporta OK.

**Acceptance Scenarios**:

1. **Given** a VPS de produção com SSH ativo, **When** um atacante tenta login por senha ou root direto, **Then** a conexão é recusada e apenas autenticação por chave (Ed25519) de usuários não-root é aceita.
2. **Given** o firewall em política padrão deny incoming, **When** se varre a superfície pública, **Then** apenas SSH, HTTP (80) e HTTPS (443) estão abertos; a porta 5432 nunca está exposta publicamente.
3. **Given** o stack Docker de produção, **When** o Compose é inspecionado, **Then** o serviço PostgreSQL não publica portas em `0.0.0.0`, imagens não usam tag `:latest`, há `restart: unless-stopped`, limites de recurso e rotação de logs configurados.
4. **Given** o site Drupal 11 em produção, **When** se valida a instalação, **Then** `devel` e `devel_php` estão desinstalados/desativados, `trusted_host_patterns` está correto, `settings.php` está read-only (444), PHP não executa em `sites/default/files`, e o cache de produção está ativo.
5. **Given** HTTPS com renovação automática, **When** se inspeciona a resposta pública, **Then** o certificado é válido e os headers `Strict-Transport-Security`, `X-Content-Type-Options`, `X-Frame-Options` e `Referrer-Policy` estão presentes.

---

### User Story 2 — Backups GFS do banco off-site (obrigatório na VPS) (Priority: P1)

Como operador, quero uma rotina **nossa** (não da hospedagem) que, todo dia na madrugada, gere dump consistente do PostgreSQL 16, inclua arquivos não versionados e configs sensíveis, envie tudo criptografado para armazenamento **fora da KingHost**, mantenha retenção **diária + semanal + mensal** e me alerte se falhar — porque a VPS **não garante** esse ciclo de backup de banco e, sem ele, falha de hospedagem = perda do negócio.

**Why this priority**: Única forma de cumprir 3-2-1 e RPO em VPS; snapshot só na máquina (ou só no provedor) não sobrevive a falha da hospedagem.

**Independent Test**: Executar `backup.sh` (e `--dry-run` antes); listar snapshots off-site e confirmar presença de pontos diários, semanais e mensais conforme política; simular falha e receber alerta; healthcheck reporta último backup do **banco** dentro da janela.

**Acceptance Scenarios**:

1. **Given** o stack em execução, **When** o backup diário roda, **Then** é gerado dump lógico consistente do PostgreSQL (via container, sem cópia a quente inconsistente de volume), mais `sites/default/files`, arquivos privados (se configurados) e configs sensíveis (`.env`, `settings.php`, proxy reverso, overrides Docker de produção).
2. **Given** um repositório de backup criptografado off-site configurado via variáveis de ambiente, **When** o backup conclui, **Then** o snapshot (incluindo o dump do banco) está armazenado fora da VPS KingHost, criptografado em repouso, com deduplicação incremental — e permanece acessível mesmo se a VPS ficar offline.
3. **Given** a política GFS (7 diários, 4 semanais, 6 mensais), **When** o operador inspeciona o repositório off-site após o ciclo de retenção mínimo, **Then** existem snapshots recuperáveis nas três cadências (diária, semanal e mensal) contendo o banco; o prune remove apenas o que está fora da política; a verificação periódica de integridade passa.
4. **Given** uma falha no dump, no envio off-site ou no espaço em disco local, **When** o job termina com erro, **Then** um alerta automático é enviado (webhook e/ou e-mail SMTP) e o log estruturado registra causa e horário — sem marcar sucesso.
5. **Given** um job já em execução, **When** outro agendamento dispara, **Then** o segundo job não sobrepõe (lock) e sai de forma segura.
6. **Given** apenas backups/snapshots eventuais da KingHost (se houver), **When** se avalia a estratégia de DR, **Then** eles **não** contam como cumprimento desta user story; a esteira off-site do projeto é a prova de aceite.

---

### User Story 3 — Recuperação parcial na VPS atual (Priority: P1)

Como operador em incidente, quero um runbook e um script de restore guiado para restaurar apenas o banco e/ou os arquivos a partir de um snapshot escolhido, sem recriar a VPS inteira, para voltar o site ao ar dentro do RTO com perda limitada ao RPO.

**Why this priority**: A maioria dos incidentes é perda parcial (DB ou files); restore parcial é o caminho mais rápido.

**Independent Test**: Em staging/local isolado, escolher um snapshot, restaurar DB e/ou files com `restore.sh`, ajustar permissões, limpar cache e validar páginas críticas.

**Acceptance Scenarios**:

1. **Given** um snapshot válido no repositório off-site, **When** o operador restaura só o banco, **Then** o PostgreSQL 16 recebe o dump via restore consistente, permissões/serviço voltam saudáveis e o site responde após limpeza de cache.
2. **Given** o mesmo contexto, **When** o operador restaura só `sites/default/files` (e private se aplicável), **Then** os arquivos voltam ao estado do snapshot com permissões corretas e mídias públicas carregam.
3. **Given** o runbook de recuperação parcial, **When** um operador treinado segue os passos sem improvisar, **Then** completa a restauração sem precisar de conhecimento implícito fora do documento.

---

### User Story 4 — Recuperação após falha da hospedagem / VPS nova (Priority: P1)

Como operador após **falha da hospedagem** (VPS inacessível, disco perdido, conta suspensa ou máquina irrecuperável), quero um runbook completo “do zero” que restaure o banco e os arquivos **somente a partir do repositório off-site** (SO/Docker → clone → secrets do backup → restore DB/files → SSL/DNS → smoke tests), para a plataforma voltar em outra VPS sem depender da KingHost antiga.

**Why this priority**: Objetivo central da análise de continuidade; se a hospedagem cai e o backup não está off-site com retenção GFS do banco, não há recuperação. Elevado a P1 junto com a esteira de backup.

**Independent Test**: Walkthrough documentado (e, quando possível, ensaio em VPS/staging limpa **sem** acesso ao disco da produção) cobrindo restore do dump do banco + files a partir do off-site até smoke tests verdes.

**Acceptance Scenarios**:

1. **Given** a VPS de produção inacessível ou destruída e um repositório off-site com snapshots GFS válidos, **When** o operador sobe uma VPS nova (KingHost ou equivalente) e segue o runbook de falha de hospedagem, **Then** prepara SO/Docker, aplica hardening mínimo, clona o repositório, restaura `.env`/`settings.php` a partir do backup off-site (nunca do Git nem da VPS antiga), sobe o stack, restaura **banco** e arquivos do snapshot escolhido (diário, semanal ou mensal conforme necessidade), configura SSL/DNS e conclui smoke tests (home, `/vagas`, login, cadastro, envio de e-mail).
2. **Given** o restore concluído, **When** o healthcheck e os smoke tests rodam, **Then** todos os critérios de aceite pós-restore passam ou falhas são listadas de forma acionável.
3. **Given** que a VPS antiga permanece offline, **When** o restore na VPS nova é validado, **Then** fica demonstrado que a recuperação **não** dependeu de disco, painel ou snapshot interno da hospedagem falha.

---

### User Story 5 — Confiança contínua via teste de restore (Priority: P3)

Como responsável por continuidade, quero uma rotina recorrente (mensal ou trimestral) de teste de restore em ambiente isolado, para garantir que os backups continuam recuperáveis e que o runbook não envelheceu.

**Why this priority**: Valida o valor real dos backups; pode começar após a esteira diária estar estável.

**Independent Test**: Executar o procedimento de teste documentado em staging/local e registrar resultado (pass/fail + data) no runbook ou log operacional.

**Acceptance Scenarios**:

1. **Given** backups diários ativos há pelo menos um ciclo de retenção mínima, **When** o teste periódico de restore é executado em ambiente isolado, **Then** a restauração completa ou parcial sucede e o resultado fica registrado.
2. **Given** uma falha no teste de restore, **When** o resultado é registrado, **Then** o operador recebe indicação clara de que o backup não está confiável até correção.

---

### Edge Cases

- Backup inicia com disco local quase cheio: job aborta antes de corromper estado, registra erro e alerta.
- Repositório off-site inacessível (rede/credencial): falha explícita com alerta; não marca backup como sucesso.
- Snapshot alvo inexistente ou corrompido no restore: script/runbook interrompe com mensagem clara; não sobrescreve produção às cegas.
- Execução concorrente de backup: lock impede sobreposição.
- `.env` / senha do repositório ausentes: scripts falham cedo com instrução de preencher `.env.backup` (nunca inventar defaults secretos).
- Ambiente local de desenvolvimento: hardening de VPS não se aplica; Compose local pode manter Postgres publicado em localhost para DX, desde que o artefato de **produção** isole a rede.
- Drupal com `private://` não configurado: backup de privados é no-op documentado; públicos e DB seguem obrigatórios.
- Certificado SSL próximo do vencimento: healthcheck sinaliza falha/aviso antes da expiração.
- Falha ou suspensão da hospedagem com VPS inacessível: recuperação usa apenas off-site + Git público/código; ausência de snapshot GFS do banco off-site é tratada como falha de continuidade (não como “limitação aceitável da VPS”).
- Operador tenta usar só backup local na VPS ou só recurso do provedor: runbook e aceite de M7 rejeitam isso como estratégia única.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: A documentação e o checklist de hardening MUST cobrir a camada VPS: SSH sem senha e sem root direto, chave Ed25519, avaliação documentada de mudança de porta SSH (decisão padrão: manter porta padrão com fail2ban + chave; mudança só se o operador optar), UFW deny incoming com SSH/80/443, Postgres 5432 nunca público, fail2ban (SSH e proxy), unattended-upgrades, NTP, HTTPS com renovação automática e headers de segurança listados no escopo.
- **FR-002**: A configuração de produção do Docker Compose MUST isolar o PostgreSQL em rede interna sem publicação pública de 5432, fixar versões de imagem (sem `:latest`), usar `restart: unless-stopped`, definir limites de CPU/memória, habilitar rotação de logs Docker e manter `.env`/credenciais fora do Git com permissões restritas (`chmod 600` no servidor).
- **FR-003**: A camada Drupal de produção MUST garantir ausência de `devel`/`devel_php`, `trusted_host_patterns` válidos, `settings.php` read-only (444), bloqueio de execução de PHP em `sites/default/files`, e cache de produção ativo — verificável por checklist e/ou healthcheck.
- **FR-004**: O sistema de backup MUST incluir **dump lógico consistente do PostgreSQL 16** (obrigatório em todo ciclo diário) obtido via container, arquivos de `sites/default/files`, arquivos privados quando existirem, e configs sensíveis de infraestrutura (`.env`, `settings.php`, proxy, overrides Docker de produção).
- **FR-005**: O motor de backup MUST ser incremental, com deduplicação e criptografia, armazenando cópias off-site fora da VPS KingHost (regra 3-2-1), de modo que falha da hospedagem não apague a única cópia. Escolha padrão documentada nas Assumptions (Restic + object storage S3-compatível).
- **FR-006**: O agendamento MUST ocorrer diariamente em horário de baixo tráfego, com exclusão mútua para impedir jobs sobrepostos.
- **FR-007**: A retenção MUST seguir política GFS **obrigatória e verificável**: 7 diários, 4 semanais e 6 mensais (incluindo o dump do banco em cada cadência retida), com limpeza automática e verificação periódica de integridade. Não cumprido = feature incompleta.
- **FR-008**: Falhas de backup MUST gerar log estruturado, checagem de espaço em disco e alerta automático (webhook e/ou e-mail), configurável só por variáveis de ambiente.
- **FR-009**: Devem existir scripts operacionais versionados de backup, restore e healthcheck (caminho alvo: `scripts/ops/`), idempotentes onde aplicável, seguros em falha parcial e com modo simulação (`--dry-run`).
- **FR-010**: Deve existir um template de variáveis de ambiente de backup (`.env.backup.example`) documentando endpoint off-site, placeholders de credenciais, senha do repositório criptografado e canal de alerta — sem valores reais.
- **FR-011**: A documentação operacional MUST incluir runbooks de hardening e de backup/recuperação (caminhos alvo: `docs/ops/hardening-vps.md` e `docs/ops/backup-e-recuperacao.md`) com RPO ≤ 24h, RTO < 1 hora, cenário de restore parcial, cenário de **falha da hospedagem / VPS nova** (restore só via off-site) e rotina de teste de restore (mensal ou trimestral).
- **FR-012**: O healthcheck MUST verificar rapidamente saúde dos serviços, espaço em disco, validade do certificado HTTPS e idade do último backup bem-sucedido **do banco** (dump no ciclo off-site).
- **FR-013**: Nenhum artefato versionado MUST conter senhas, chaves de acesso remoto, tokens ou secrets reais; apenas placeholders e referências a variáveis de ambiente.
- **FR-014**: Toda ação na VPS de produção MUST ser descrita para execução pelo operador humano; automação de IA não executa acesso remoto à VPS.
- **FR-015**: Planejamento e implementação MUST seguir princípios de modularidade, scripts idempotentes, tratamento rigoroso de erros e clareza operacional (pacote `mattpocock/skills` onde aplicável) e aplicar a skill **ponytail** (versão mais recente em skills.sh) para diffs mínimos e checagens explícitas do que não foi verificado.
- **FR-016**: A estratégia de continuidade MUST **não** depender de backups gerenciados da VPS/KingHost. Snapshots do provedor, se mencionados, são opcionais e complementares; o aceite de M7 exige prova de dumps do PostgreSQL com retenção diária/semanal/mensal no repositório off-site controlado pelo projeto.

### Key Entities

- **Snapshot de backup**: Ponto no tempo criptografado no repositório off-site; contém dump do banco, arquivos e configs sensíveis daquele ciclo.
- **Política de retenção GFS**: Regras de quantos snapshots diários/semanais/mensais permanecem após prune.
- **Incidente de recuperação**: Evento que dispara restore parcial ou total; classificado por escopo (DB, files, VPS completa, **falha da hospedagem**).
- **Checklist de hardening**: Lista verificável de controles nas camadas VPS, Docker e Drupal.
- **Objetivos de continuidade**: RPO (perda máxima de dados aceitável) e RTO (tempo máximo para restaurar serviço), inclusive sob falha do provedor.
- **Fonte canônica de backup**: Repositório off-site do projeto (não o disco da VPS nem o painel KingHost).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Após hardening, varredura externa não encontra a porta do banco de dados aberta; apenas os serviços web e SSH acordados respondem publicamente.
- **SC-002**: Tentativas de login SSH por senha ou como root são rejeitadas em 100% dos testes do checklist.
- **SC-003**: Backup automatizado do **banco** (dump no ciclo off-site) conclui com sucesso em ≥ 95% dos dias em uma janela de 30 dias; falhas geram alerta em menos de 15 minutos após o término do job.
- **SC-004**: Em exercício de restore parcial (banco ou arquivos) em ambiente isolado, o serviço volta utilizável em menos de 1 hora (RTO) a partir de snapshot com no máximo 24h de atraso (RPO).
- **SC-005**: Em walkthrough de **falha da hospedagem** (VPS nova sem acesso à antiga), o operador completa o runbook até smoke tests (home, listagem de vagas, login, cadastro, e-mail) restaurando o banco só do off-site, sem passos não documentados.
- **SC-006**: Healthcheck reporta em uma única execução o estado de containers, disco, SSL e idade do último backup do banco, com falha explícita se o último sucesso ultrapassar 36h.
- **SC-007**: Revisão de segurança confirma ausência de secrets reais em arquivos versionados e permissões restritas dos arquivos sensíveis no servidor.
- **SC-008**: Aceite de M7 de segurança/continuidade assinado com checklist de hardening, prova de retenção GFS (diário/semanal/mensal) do dump no off-site e teste de restore (pelo menos um ensaio de falha de hospedagem ou equivalente) registrados.
- **SC-009**: Após o ciclo mínimo de retenção, auditoria do repositório off-site confirma existência de pontos recuperáveis nas cadências diária, semanal e mensal contendo o banco — independentemente de qualquer recurso de backup da KingHost.

## Assumptions

- Produção roda em VPS Linux KingHost com Docker Compose, Apache (ou proxy reverso à frente), Drupal 11 e PostgreSQL 16; raiz da app em `/var/www/html`.
- **VPS não inclui garantia de backup GFS do PostgreSQL** utilizável para DR; por isso esta feature implementa e opera a esteira própria off-site.
- O `docker-compose.yml` atual publica Postgres para DX local; a especificação exige artefato/override de **produção** que remova essa exposição pública — sem quebrar o fluxo local de desenvolvimento.
- RPO alvo = 24 horas; RTO alvo = menos de 1 hora para restore parcial na VPS atual; sob falha de hospedagem o RTO depende de provisionar VPS nova + DNS/SSL, mas o runbook e os dados off-site MUST tornar a reconstituição possível sem a máquina antiga.
- Motor padrão = Restic + object storage S3-compatível; BorgBackup fica como alternativa documentada apenas se o operador já tiver padrão Borg consolidado.
- Canal de alerta padrão = webhook (ex. Slack/Discord/generic); SMTP opcional reutilizando capacidade já usada pelo Drupal quando configurado.
- Agendamento via `systemd timer` preferencial; `cron` + `flock` aceitável se systemd não estiver disponível na imagem/host.
- Skills: durante `/speckit-plan` e implementação, consultar `mattpocock/skills` (`to-spec`, arquitetura/modularidade, escrita para agentes) e carregar **ponytail** (`dietrichgebert/ponytail`, skill mais recente do catálogo) para ajustes e verificações com menor diff possível.
- `devel`/`devel_php` hoje aparecem em Composer e em `core.extension` de sync: a remoção/desativação em produção fará parte do plano (require-dev / exclusão em deploy `--no-dev` e/ou desinstalação + limpeza de config de prod), sem deixar a plataforma local sem ferramentas de debug se o time depender delas em não-produção.
- Não há execução SSH pelo agente; scripts são preparados no repositório e o operador aplica na VPS.
- Teste de restore periódico: trimestral no mínimo; mensal recomendado após o primeiro mês estável.

## Dependencies

- Milestone M7 do `PRD.md` (hardening, backup Postgres, checklist de segurança).
- Regra `estagio-acesso-vps` (sem SSH pelo agente; secrets só em env local do operador).
- Fluxo de deploy já documentado (ex. `specs/016-deploy-producao-layout` / runbooks existentes): DRP deve referenciar, não duplicar em conflito, a receita `cim`/`updb`/`cr`.
- Script legado `scripts/dump-prod-and-import-local.ps1` (espelhamento prod→local): permanece para DX; a esteira Restic é a fonte canônica de backup off-site de produção.
- Conta e bucket no provedor off-site (a criar pelo operador) e secrets apenas em `.env` / `.env.backup` no servidor.

## Guardião do Escopo (PRD)

Esta feature é majoritariamente NFR/ops (scripts, docs, Compose de produção, checklist). **Pode** exigir atualização cirúrgica do `PRD.md` na seção **§7 M7** (e eventualmente §6.4/§6.6) para refletir: backup incremental off-site criptografado, RPO/RTO, runbook DRP e healthcheck — além do “backup Postgres” já citado.

**Pergunta ao product owner:** *Essa alteração estrutural/operacional de M7 exige atualização no `PRD.md`?* (Recomendação da spec: **sim**, atualização cirúrgica só da linha M7 / NFRs de continuidade.)
