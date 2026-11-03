# -*- coding: utf-8 -*-
"""
Convert all Markdown & HTML documentation & marketing materials of MOCAS to professional A4 PDFs.
Uses Python markdown + Chrome headless --print-to-pdf.
"""

import os
import sys
import subprocess
import glob
import markdown

CHROME_PATH = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
if not os.path.exists(CHROME_PATH):
    CHROME_PATH = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"

DOCS_DIR = r"C:\Users\USER PRO\Desktop\MOCAS\Documentation"
MKT_DIR = r"C:\Users\USER PRO\Desktop\MOCAS\Marketing"

TEMPLATE = """<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{title}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap');
        
        @page {{
            size: A4;
            margin: 18mm 16mm 18mm 16mm;
            @bottom-right {{
                content: counter(page);
                font-size: 9pt;
                color: #6b7280;
                font-family: 'Plus Jakarta Sans', sans-serif;
            }}
            @bottom-left {{
                content: "SLAH MOCAS - Plateforme Intelligente de Gestion Scolaire";
                font-size: 8pt;
                color: #9ca3af;
                font-family: 'Plus Jakarta Sans', sans-serif;
            }}
        }}

        body {{
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 10pt;
            line-height: 1.6;
            color: #1f2937;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }}

        .cover {{
            page-break-after: always;
            text-align: center;
            padding-top: 60mm;
            padding-bottom: 40mm;
        }}

        .cover-badge {{
            display: inline-block;
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            border-radius: 9999px;
            padding: 6px 18px;
            font-size: 9pt;
            font-weight: 800;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            margin-bottom: 20px;
        }}

        .cover h1 {{
            font-size: 28pt;
            font-weight: 900;
            color: #064e3b;
            line-height: 1.15;
            margin: 0 0 15px 0;
            letter-spacing: -0.02em;
        }}

        .cover .subtitle {{
            font-size: 13pt;
            color: #4b5563;
            max-width: 500px;
            margin: 0 auto 30px auto;
            line-height: 1.5;
        }}

        .cover .meta {{
            margin-top: 40mm;
            border-top: 2px solid #e5e7eb;
            padding-top: 15px;
            font-size: 9pt;
            color: #6b7280;
            line-height: 1.8;
        }}

        h1, h2, h3, h4 {{
            color: #064e3b;
            font-weight: 800;
            letter-spacing: -0.01em;
            page-break-after: avoid;
        }}

        h1 {{
            font-size: 18pt;
            border-bottom: 2px solid #059669;
            padding-bottom: 6px;
            margin-top: 24pt;
            margin-bottom: 12pt;
            page-break-before: auto;
        }}

        h2 {{
            font-size: 13pt;
            margin-top: 18pt;
            margin-bottom: 8pt;
            color: #047857;
        }}

        h3 {{
            font-size: 11pt;
            margin-top: 12pt;
            margin-bottom: 6pt;
            color: #111827;
        }}

        p {{
            margin: 0 0 10pt 0;
            text-align: justify;
        }}

        ul, ol {{
            margin: 0 0 12pt 0;
            padding-left: 20px;
        }}

        li {{
            margin-bottom: 4pt;
        }}

        strong {{
            color: #111827;
            font-weight: 700;
        }}

        table {{
            width: 100%;
            border-collapse: collapse;
            margin: 14pt 0;
            font-size: 8.5pt;
            page-break-inside: avoid;
        }}

        th, td {{
            border: 1px solid #d1d5db;
            padding: 7px 10px;
            text-align: left;
            vertical-align: top;
        }}

        th {{
            background: #065f46;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 7.5pt;
            letter-spacing: 0.05em;
        }}

        tr:nth-child(even) {{
            background: #f9fafb;
        }}

        code {{
            font-family: 'JetBrains Mono', monospace;
            background: #f3f4f6;
            color: #047857;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8.5pt;
            border: 1px solid #e5e7eb;
        }}

        pre {{
            background: #0f172a;
            color: #f8fafc;
            padding: 12pt;
            border-radius: 8px;
            overflow-x: auto;
            font-family: 'JetBrains Mono', monospace;
            font-size: 8pt;
            line-height: 1.45;
            margin: 12pt 0;
            page-break-inside: avoid;
        }}

        pre code {{
            background: transparent;
            color: inherit;
            padding: 0;
            border: none;
        }}

        blockquote {{
            border-left: 4px solid #059669;
            background: #ecfdf5;
            margin: 12pt 0;
            padding: 10pt 14pt;
            border-radius: 0 8px 8px 0;
            color: #064e3b;
            font-size: 9pt;
        }}

        hr {{
            border: none;
            border-top: 1px solid #e5e7eb;
            margin: 20pt 0;
        }}

        .badge-pill {{
            display: inline-block;
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 7.5pt;
            font-weight: 700;
        }}
    </style>
</head>
<body>
    {content}
</body>
</html>
"""

def md_to_pdf(md_path, pdf_path, add_cover=False, doc_title=""):
    print(f"Converting: {os.path.basename(md_path)} -> {os.path.basename(pdf_path)}")
    with open(md_path, 'r', encoding='utf-8') as f:
        md_text = f.read()

    # Convert markdown to HTML
    html_body = markdown.markdown(
        md_text,
        extensions=['tables', 'fenced_code', 'codehilite', 'nl2br', 'sane_lists']
    )

    title = doc_title or os.path.splitext(os.path.basename(md_path))[0].replace('_', ' ').title()

    full_html = TEMPLATE.format(
        title=title,
        content=html_body
    )

    temp_html = md_path + ".temp.html"
    with open(temp_html, 'w', encoding='utf-8') as f:
        f.write(full_html)

    # Call Chrome headless to print to PDF
    cmd = [
        CHROME_PATH,
        "--headless",
        "--disable-gpu",
        "--no-pdf-header-footer",
        f"--print-to-pdf={pdf_path}",
        temp_html
    ]

    subprocess.run(cmd, check=True)

    if os.path.exists(temp_html):
        os.remove(temp_html)

    size = os.path.getsize(pdf_path)
    print(f"  [OK] Created {pdf_path} ({size:,} bytes)")

def html_to_pdf(html_path, pdf_path):
    print(f"Converting HTML: {os.path.basename(html_path)} -> {os.path.basename(pdf_path)}")
    cmd = [
        CHROME_PATH,
        "--headless",
        "--disable-gpu",
        "--no-pdf-header-footer",
        f"--print-to-pdf={pdf_path}",
        html_path
    ]
    subprocess.run(cmd, check=True)
    size = os.path.getsize(pdf_path)
    print(f"  [OK] Created {pdf_path} ({size:,} bytes)")

def main():
    # 1. Documentation
    print("\n=== CONVERTING DOCUMENTATION ===")
    manuel_md = os.path.join(DOCS_DIR, "manuel_complet_mocas.md")
    manuel_pdf = os.path.join(DOCS_DIR, "Manuel_Complet_Utilisateur_SLAH_MOCAS.pdf")
    if os.path.exists(manuel_md):
        md_to_pdf(manuel_md, manuel_pdf, doc_title="SLAH MOCAS - Manuel Utilisateur Complet")

    guide_html = os.path.join(DOCS_DIR, "guide_utilisateur_mocas.html")
    guide_pdf = os.path.join(DOCS_DIR, "Guide_Interactif_SLAH_MOCAS.pdf")
    if os.path.exists(guide_html):
        html_to_pdf(guide_html, guide_pdf)

    # 2. Marketing
    print("\n=== CONVERTING MARKETING DOCUMENTS ===")
    mkt_files = glob.glob(os.path.join(MKT_DIR, "*.md"))
    for md_file in mkt_files:
        basename = os.path.splitext(os.path.basename(md_file))[0]
        pdf_name = basename.replace('_', ' ').title().replace(' ', '_') + ".pdf"
        pdf_path = os.path.join(MKT_DIR, pdf_name)
        md_to_pdf(md_file, pdf_path)

    affiches_html = os.path.join(MKT_DIR, "affiches_mocas.html")
    affiches_pdf = os.path.join(MKT_DIR, "Affiches_Marketing_SLAH_MOCAS.pdf")
    if os.path.exists(affiches_html):
        html_to_pdf(affiches_html, affiches_pdf)

    print("\n=== ALL PDFS SUCCESSFULLY GENERATED ===")

if __name__ == "__main__":
    main()
