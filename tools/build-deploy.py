#!/usr/bin/env python3
"""Prépare le paquet de déploiement cPanel.

Produit :
  dist/lms-deploy.zip     contenu de Source/librarian à la racine de l'archive,
                          à décompresser dans public_html (ou dans le dossier
                          du sous-domaine), sans les fichiers de développement ;
  dist/lms-database.sql   dump complet pour phpMyAdmin : schéma d'origine avec
                          les données de démonstration (project.sql), puis
                          migration vers le schéma unifié
                          (schema-modernization.sql).

Usage : python tools/build-deploy.py
"""

import os
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
APP = os.path.join(ROOT, "Source", "librarian")
DIST = os.path.join(ROOT, "dist")
ZIP_PATH = os.path.join(DIST, "lms-deploy.zip")
SQL_PATH = os.path.join(DIST, "lms-database.sql")

# Jamais téléversés : tests, journaux, configuration locale, artefacts.
EXCLUDED_NAMES = {"tests", "server.log", "config.local.php", ".DS_Store", "Thumbs.db"}
EXCLUDED_SUFFIXES = (".log", ".tmp", ".bak", ".old")


def excluded(rel_path):
    parts = rel_path.replace("\\", "/").split("/")
    if any(part in EXCLUDED_NAMES for part in parts):
        return True
    return rel_path.endswith(EXCLUDED_SUFFIXES)


def build_zip():
    files = 0
    with zipfile.ZipFile(ZIP_PATH, "w", zipfile.ZIP_DEFLATED) as archive:
        for dirpath, dirnames, filenames in os.walk(APP):
            rel_dir = os.path.relpath(dirpath, APP)
            if rel_dir == ".":
                rel_dir = ""
                dirnames[:] = [d for d in dirnames if d not in EXCLUDED_NAMES]
            for name in sorted(filenames):
                rel = os.path.join(rel_dir, name) if rel_dir else name
                if excluded(rel):
                    continue
                archive.write(os.path.join(dirpath, name), rel.replace("\\", "/"))
                files += 1
    return files


def build_sql():
    def read(name):
        with open(os.path.join(ROOT, name), encoding="utf-8") as handle:
            return handle.read()

    # Le mode STRICT fait échouer la conversion de la date corrompue
    # '02/0419' (erreur 1411) : on l'assouplit pour tout l'import.
    relax = "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';\nSET NAMES utf8mb4;\n"

    content = (
        "-- LMS — base de données prête pour phpMyAdmin (cPanel).\n"
        "-- À importer dans la base créée depuis « Bases de données MySQL » :\n"
        "-- ce fichier ne crée ni ne sélectionne aucune base.\n"
        "--\n"
        "-- 1/2 : schéma d'origine + données de démonstration (project.sql)\n"
        + relax
        + "\n"
        + read("project.sql")
        + "\n\n-- 2/2 : schéma unifié (schema-modernization.sql)\n"
        + relax
        + "\n"
        + read("schema-modernization.sql")
    )

    with open(SQL_PATH, "w", encoding="utf-8", newline="\n") as handle:
        handle.write(content)
    return len(content)


def main():
    os.makedirs(DIST, exist_ok=True)
    for stale in (ZIP_PATH, SQL_PATH):
        if os.path.exists(stale):
            os.remove(stale)

    files = build_zip()
    size = build_sql()

    print("Paquet prêt :")
    print(f"  {ZIP_PATH}  ({files} fichiers, {os.path.getsize(ZIP_PATH) / 1048576:.1f} Mo)")
    print(f"  {SQL_PATH}  ({size / 1024:.0f} ko)")


if __name__ == "__main__":
    main()
