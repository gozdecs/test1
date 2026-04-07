#!/usr/bin/env python3
"""
CSV dosyasini data/firms.json formatina donusturur.

Ornek:
python3 scripts/import_firmalar.py data/firms-template.csv --output data/firms.json
"""

from __future__ import annotations

import argparse
import csv
import json
import re
from pathlib import Path


DEFAULT_SECTORS = [
    {"id": "ileri-muhendislik", "name": "Ileri Muhendislik Teknolojileri", "icon": "gears"},
    {"id": "savunma", "name": "Savunma Sanayii Teknolojileri", "icon": "shield"},
    {"id": "havacilik-uzay", "name": "Havacilik ve Uzay Teknolojileri", "icon": "satellite"},
    {"id": "denizcilik", "name": "Denizcilik Teknolojileri", "icon": "ship"},
    {"id": "endustriyel-tasarim", "name": "Endustriyel Tasarim Teknolojileri", "icon": "desktop"},
    {"id": "saglik", "name": "Saglik Bilimleri Teknolojileri", "icon": "heartbeat"},
    {"id": "ileri-elektronik", "name": "Ileri Elektronik Teknolojileri", "icon": "chip"},
    {"id": "enerji", "name": "Enerji Teknolojileri", "icon": "wind"},
    {"id": "ileri-malzeme", "name": "Ileri Malzeme Teknolojileri", "icon": "flask"},
    {"id": "diger", "name": "Diger", "icon": "grid"},
]


def normalize_text(value: str | None) -> str:
    return (value or "").strip()


def slugify(value: str) -> str:
    text = normalize_text(value).lower()
    replacements = {
        "ç": "c",
        "ğ": "g",
        "ı": "i",
        "ö": "o",
        "ş": "s",
        "ü": "u",
        "İ": "i",
    }
    for source, target in replacements.items():
        text = text.replace(source, target)
    text = re.sub(r"[^a-z0-9]+", "-", text)
    return text.strip("-")


def pick(row: dict[str, str], keys: list[str]) -> str:
    for key in keys:
        value = normalize_text(row.get(key))
        if value:
            return value
    return ""


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Firma CSV dosyasini JSON'a cevirir.")
    parser.add_argument("input_csv", help="Girdi CSV dosya yolu")
    parser.add_argument("--output", "-o", default="data/firms.json", help="Cikti JSON dosya yolu")
    return parser.parse_args()


def main() -> None:
    args = parse_args()
    input_path = Path(args.input_csv)
    output_path = Path(args.output)

    if not input_path.exists():
        raise FileNotFoundError(f"Girdi dosyasi bulunamadi: {input_path}")

    sectors = [dict(item) for item in DEFAULT_SECTORS]
    sector_ids = {sector["id"] for sector in sectors}
    sector_slug_to_id = {slugify(sector["name"]): sector["id"] for sector in sectors}

    companies = []
    skipped_rows = 0

    with input_path.open("r", encoding="utf-8-sig", newline="") as file:
        reader = csv.DictReader(file)
        for row in reader:
            name = pick(row, ["firma_adi", "name", "company_name", "firma"])
            if not name:
                skipped_rows += 1
                continue

            sector_label = pick(row, ["sektor", "sector", "sector_name", "kategori"])
            sector_id = pick(row, ["sector_id", "sectorId", "sektor_id"])
            sector_id = slugify(sector_id)

            if not sector_id and sector_label:
                sector_id = sector_slug_to_id.get(slugify(sector_label), "")

            if not sector_id:
                sector_id = "diger"

            if sector_id not in sector_ids:
                new_sector_name = sector_label or sector_id.replace("-", " ").title()
                sectors.append({"id": sector_id, "name": new_sector_name, "icon": "grid"})
                sector_ids.add(sector_id)
                sector_slug_to_id[slugify(new_sector_name)] = sector_id

            companies.append(
                {
                    "name": name,
                    "sectorId": sector_id,
                    "description": pick(row, ["aciklama", "description", "detay"]),
                    "city": pick(row, ["sehir", "city", "il"]),
                    "website": pick(row, ["website", "web", "url"]),
                }
            )

    output_path.parent.mkdir(parents=True, exist_ok=True)
    with output_path.open("w", encoding="utf-8") as file:
        json.dump({"sectors": sectors, "companies": companies}, file, ensure_ascii=False, indent=2)

    print(
        f"Tamamlandi. {len(companies)} firma aktarildi, {len(sectors)} sektor yazildi. "
        f"Atlanan satir: {skipped_rows}. Cikti: {output_path}"
    )


if __name__ == "__main__":
    main()
