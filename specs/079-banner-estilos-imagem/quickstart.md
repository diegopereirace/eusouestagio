# Quickstart: Cadastro de imagens de banners

## Tamanhos por local

| Local de exibição | Desktop | Mobile | Observação |
|-------------------|---------|--------|------------|
| Home | **1920 × 730** | **828 × 1104** (3:4) | Texto e pessoas na área central |
| Para Empresas | **1920 × 730** | **828 × 621** (4:3) | Botões em **overlay** na base da arte no mobile — reserve os **~30% inferiores (≈185 px)** sem texto/rosto crítico |
| Para Estudantes | **1920 × 730** | **828 × 621** (4:3) | Igual Para Empresas (overlay + área livre inferior) |
| Internas | **1800 × 500** | **828 × 460** | Faixa larga e baixa |
| Quem Somos | PNG com transparência (~1200 px de largura) | Não usa | Sem corte; só redimensiona; sem resolução mínima bloqueante |

## Regras rápidas

1. Formato: **PNG, JPG ou WebP** — máximo **2 MB**.
2. Sempre prepare **duas artes** (desktop e mobile). Não reaproveite a mesma imagem.
3. Deixe ~**8% de margem** nas bordas: textos e rostos na área central.
4. Depois do upload, clique no **ponto de interesse** (cruzinha) sobre o rosto ou o título — o sistema recorta em volta desse ponto se a proporção não bater.

## Passo a passo no admin

1. **Conteúdo → Adicionar conteúdo → Banner**.
2. Escolha o **Local de exibição**.
3. Suba **Imagem Desktop** e **Imagem Mobile** (exceto Quem Somos).
4. Ajuste o ponto focal (opcional) e preencha o **texto alternativo**.
5. Salve e confira a página pública em desktop e no celular.

## Se aparecer o aviso de proporção

A arte está fora do tamanho esperado. O Drupal **ainda salva**, mas vai recortar ao redor do ponto focal. Solução ideal: exportar de novo no tamanho da tabela acima.

## Deploy (origem → destino)

Na origem, após alterar config no admin:

```bash
# Com config_ignore=*, use --deactivate-config-ignore e revise o diff
# para versionar só os YAMLs desta feature.
docker compose exec -T drupal php vendor/bin/drush.php cex -y --deactivate-config-ignore
docker compose exec -T drupal php vendor/bin/drush.php cr
```

Em produção: `bash scripts/deploy-prod.sh` (aplica `custom_configs_update_11115` / `11116` / `11117` via `updb`).

PDF de orientações para o time de design: `python specs/079-banner-estilos-imagem/gerar-pdf-orientacoes.py` (gera `orientacoes-imagens-banners.pdf`; requer `fpdf2`). Atualize o script junto com a tabela de tamanhos.

## O que mudou tecnicamente (resumo)

- Módulo **Focal Point**: o editor marca o ponto importante da imagem.
- **Image styles** com proporção fixa + WebP (desktop 1920×730, mobile por local; internas com srcset md/sm).
- CSS com a **mesma proporção** do style — sem cortar no navegador.
- Formulário com guia, limite de 2 MB e avisos não bloqueantes de proporção/tamanho (Quem Somos sem `min_resolution` de campo).
