# Himachal Tourism website

WordPress theme and page text for https://himachal-tourism.com/, an independent travel guide to Himachal Pradesh.

- `himachal-tourism/` is the WordPress theme. Zip this folder and upload it under Appearance > Themes.
- `content-source/` holds the page text (`a*.txt`), sources and photo lists (`*.json`) and `build.py`, which builds `himachal-tourism/content-updates/`.
- New text and photos go live from Tools > Himachal content updates in WordPress. Each update can be undone.

Rebuild the page text: `PYTHONUTF8=1 python content-source/build.py` (needs `pip install markdown`).

The post types come from the separate Himachal Tourism Core plugin, which is not in this repository.
