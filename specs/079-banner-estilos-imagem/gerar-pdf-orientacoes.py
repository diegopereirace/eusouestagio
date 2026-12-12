"""Gera orientacoes-imagens-banners.pdf (guia para quem cria/cadastra artes).

Uso (a partir da raiz do repo):
    python specs/079-banner-estilos-imagem/gerar-pdf-orientacoes.py

Requer: pip install fpdf2. Usa Arial do Windows (ou defina ARIAL_DIR).
Mantenha a tabela alinhada a modules/custom/custom_banners/src/BannerImageGuide.php
e a quickstart.md.
"""

from __future__ import annotations

import os
from pathlib import Path

from fpdf import FPDF

FONT_DIR = Path(os.environ.get("ARIAL_DIR", r"C:\Windows\Fonts"))
OUT = Path(__file__).with_name("orientacoes-imagens-banners.pdf")

NAVY = (0, 48, 96)
ORANGE = (253, 123, 26)
GRAY = (90, 98, 110)

# Pagina, computador, celular, dica
ROWS = [
    ("Home", "1920 × 730", "828 × 1104", "Textos e pessoas no centro"),
    (
        "Para Empresas",
        "1920 × 730",
        "828 × 621",
        "No celular, os botões ficam sobre a base da imagem: deixe os 30% inferiores livres",
    ),
    ("Para Estudantes", "1920 × 730", "828 × 621", "Mesmo padrão de Para Empresas"),
    ("Páginas internas", "1800 × 500", "828 × 460", "Imagem larga e mais baixa"),
    (
        "Quem Somos",
        "PNG transparente (~1200 px largura)",
        "Não usa",
        "Não é cortada; só redimensionada",
    ),
]

RULES = [
    "Use PNG, JPG ou WebP, com no máximo 2 MB.",
    "Prepare duas artes diferentes (uma para computador e outra para celular). "
    "Não use a mesma imagem nos dois.",
    "Deixe uma margem de cerca de 8% nas bordas: textos e rostos devem ficar na área central.",
    "Depois de enviar a imagem, clique no ponto de interesse (a cruzinha) sobre o rosto ou o "
    "título principal. Assim, se a proporção não bater exatamente, o recorte preserva o que importa.",
]

STEPS = [
    "Em Conteúdo, escolha Adicionar conteúdo → Banner.",
    "Selecione o local de exibição (Home, Para Empresas, etc.).",
    "Envie a imagem para computador e a imagem para celular (exceto Quem Somos, que usa só uma).",
    "Ajuste o ponto de interesse, se quiser, e preencha o texto alternativo (descrição da imagem).",
    "Salve e confira o resultado no site, no computador e no celular.",
]


class Guia(FPDF):
    def footer(self) -> None:
        self.set_y(-12)
        self.set_font("Arial", "", 8)
        self.set_text_color(*GRAY)
        self.cell(0, 6, f"{self.page_no()}", align="C")


def titulo(pdf: FPDF, texto: str) -> None:
    pdf.ln(3)
    pdf.set_font("Arial", "B", 13)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 8, texto, new_x="LMARGIN", new_y="NEXT")
    pdf.set_text_color(30, 30, 30)
    pdf.set_font("Arial", "", 10.5)


def lista(pdf: FPDF, itens: list[str]) -> None:
    for i, item in enumerate(itens, 1):
        pdf.set_x(pdf.l_margin)
        pdf.multi_cell(0, 5.8, f"{i}. {item}", align="L", new_x="LMARGIN", new_y="NEXT")
        pdf.ln(0.8)


def tabela(pdf: FPDF) -> None:
    widths = [34, 38, 28, 90]
    heads = ["Página", "Computador", "Celular", "Dica"]
    pdf.set_font("Arial", "B", 10)
    pdf.set_fill_color(*NAVY)
    pdf.set_text_color(255, 255, 255)
    for w, h in zip(widths, heads):
        pdf.cell(w, 8, f" {h}", border=0, fill=True)
    pdf.ln()
    pdf.set_text_color(30, 30, 30)
    pdf.set_font("Arial", "", 9.5)
    for idx, row in enumerate(ROWS):
        # Altura da linha = maior numero de linhas entre as colunas.
        lines = max(
            len(pdf.multi_cell(w - 2, 5.4, c, align="L", dry_run=True, output="LINES"))
            for w, c in zip(widths, row)
        )
        h = lines * 5.4 + 3
        y0 = pdf.get_y()
        x0 = pdf.l_margin
        if idx % 2 == 0:
            pdf.set_fill_color(244, 246, 249)
            pdf.rect(x0, y0, sum(widths), h, style="F")
        x = x0
        for w, c in zip(widths, row):
            pdf.set_xy(x + 1, y0 + 1.5)
            pdf.multi_cell(w - 2, 5.4, c, align="L", new_x="RIGHT", new_y="TOP")
            x += w
        pdf.set_y(y0 + h)
    pdf.ln(1)


def diagrama_mobile(pdf: FPDF) -> None:
    """Esquema 4:3 (828 x 621) com a area dos botoes e dos pontos."""
    pdf.ln(7)
    top = pdf.get_y()
    x = pdf.l_margin
    w = 70.0
    h = w * 621 / 828
    pdf.set_draw_color(*NAVY)
    pdf.set_fill_color(225, 230, 236)
    pdf.rect(x, top, w, h, style="DF")

    zone = h * 0.30
    pdf.set_fill_color(255, 224, 196)
    pdf.rect(x, top + h - zone, w, zone, style="F")
    pdf.set_draw_color(*ORANGE)
    pdf.set_line_width(0.3)
    pdf.line(x, top + h - zone, x + w, top + h - zone)

    # botoes
    bw = (w - 12) / 2
    by = top + h - 0.20 * h
    pdf.set_fill_color(*ORANGE)
    pdf.rect(x + 4, by, bw, 5.2, style="F")
    pdf.set_fill_color(255, 255, 255)
    pdf.set_draw_color(*NAVY)
    pdf.rect(x + 8 + bw, by, bw, 5.2, style="DF")
    # pontos
    pdf.set_fill_color(*ORANGE)
    pdf.rect(x + w / 2 - 4, top + h - 3, 4, 1.4, style="F")
    pdf.set_fill_color(140, 150, 166)
    pdf.ellipse(x + w / 2 + 1.5, top + h - 3, 1.4, 1.4, style="F")

    pdf.set_font("Arial", "B", 8)
    pdf.set_text_color(*NAVY)
    pdf.set_xy(x, top + h / 3)
    pdf.cell(w, 5, "Arte segura: 828 × 621 px (4:3)", align="C")
    pdf.set_font("Arial", "B", 7)
    pdf.set_text_color(170, 80, 10)
    pdf.set_xy(x, top + h - zone + 1)
    pdf.cell(w, 4, "ÁREA LIVRE: botões e pontos de navegação", align="C")

    tx = x + w + 8
    pdf.set_xy(tx, top)
    pdf.set_font("Arial", "B", 10)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 6, "Banner no celular (Para Empresas e Para Estudantes)")
    pdf.set_xy(tx, top + 8)
    pdf.set_font("Arial", "", 9.5)
    pdf.set_text_color(30, 30, 30)
    pdf.multi_cell(
        pdf.w - pdf.r_margin - tx,
        5.2,
        align="L",
        text="A faixa laranja clara (30% inferiores, ≈ 185 px de altura) é onde ficam os "
        "botões e os pontos de navegação. Não coloque textos, rostos ou detalhes "
        "importantes nessa faixa: eles seriam cobertos.",
    )
    pdf.set_y(top + h + 2)
    pdf.set_text_color(30, 30, 30)


def main() -> None:
    pdf = Guia(format="A4")
    pdf.add_font("Arial", "", str(FONT_DIR / "arial.ttf"))
    pdf.add_font("Arial", "B", str(FONT_DIR / "arialbd.ttf"))
    pdf.set_margins(15, 15, 15)
    pdf.set_auto_page_break(auto=True, margin=15)
    pdf.set_title("Orientações para cadastro de imagens de banners")
    pdf.add_page()

    pdf.set_font("Arial", "B", 17)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 10, "Orientações para cadastro de imagens de banners", new_x="LMARGIN", new_y="NEXT")

    titulo(pdf, "Tamanhos por página")
    tabela(pdf)
    diagrama_mobile(pdf)

    titulo(pdf, "Regras gerais")
    lista(pdf, RULES)

    titulo(pdf, "Como cadastrar")
    lista(pdf, STEPS)

    titulo(pdf, "Se aparecer aviso de proporção")
    pdf.multi_cell(
        0,
        5.8,
        align="L",
        text="A imagem está em um tamanho diferente do esperado. Ela ainda será salva, mas poderá "
        "ser cortada em volta do ponto de interesse. O ideal é exportar de novo no tamanho "
        "indicado na tabela acima.",
    )

    pdf.output(str(OUT))
    print(f"PDF gerado: {OUT} ({pdf.page_no()} página(s))")


if __name__ == "__main__":
    main()
