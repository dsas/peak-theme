# Peak

A warm, textured block theme for deansas.org (writing) and photos.deansas.org (photos). Both sites run the same theme, so they can merge later without a redesign. Requires WordPress 6.7+ and PHP 8.1+.

## Features

- **Seasonal hills:** the homepage hills change through the year, with calendar steps, the sun's height, and snow and fog days. Preview any date with `?peak_date=YYYY-MM-DD` (those pages aren't indexed).
- **Cyclist:** rides along the homepage hills once when the page loads.
- **Colourways:** Peak (light) and Dusk (dark), switchable by visitors. Without a stored choice, the visitor's system setting decides.
- **Writing and photos:** posts with the Image or Gallery format are photo posts, with their own templates, justified galleries and a photo grid. Writing lists leave them out. See [Writing and photos](#writing-and-photos).
- **Writing timeline:** all writing grouped by year, with a rail of links to each year and topic chips on the Writing page and archives. Untitled posts (asides) show their whole text.
- **Recent writing:** a short list of the newest titled posts on the homepage, under each post ("More from…", from the same category) and on the 404 page. Asides are left out, since the list shows titles only.
- **Footnote previews:** hovering or tabbing to a footnote number shows the footnote in a small card, on wide screens with a mouse. Clicking the number still jumps to the footnote.
- **404 page:** a moorland fingerpost pointing to Writing and Photos, and a search box.
- **Jetpack extras:** Likes and the WordPress.com comment form styled to match, in both colourways.
- **Sushi:** an easter egg. Visit the homepage with `#sushi` to turn it on in that browser, and `#nosushi` to turn it off.

## Writing guide

### Writing and photos

Posts with the **Image** or **Gallery** post format are photo posts. Everything else is writing. The theme routes them itself:

- A photo post uses the **Photo post** template (`single-photo`): the featured image full width (or the first image, if there's no featured image), then any gallery in justified rows.
- An archive with no writing in it (a tag, category or date that only has photos) uses **Photo archive** (`photos-archive`), a justified grid.
- Writing archives, the timeline and "More from…" leave photo posts out, and older/newer links never cross between the two kinds.
- The **Photos grid** template is chosen per page; it's the front page of photos.deansas.org.

### Blocks and patterns

- **Block styles:** Boxout (on Group) for asides, Timeline (on List; start each item with bold text for its date), Emoji list (on List; start each item with an emoji) and Chips (on Categories).
- **Patterns** (in the Peak category): About: who I am, About: favourites, Colophon, Home intro, Timeline.
- **Writing timeline block:** pick a layout in the inserter or the block sidebar: **Writing timeline** (grouped by year, with optional excerpts and thumbnails) or **Recent writing** (dates and titles only). Both can set the number of posts (0 shows every post) and end with an "All writing" link.
- **Galleries:** use the core Gallery block. In photo posts it becomes wide justified rows; Jetpack's tiled gallery keeps its own layout.

### Posts and pages

- **Featured images on writing posts:** landscape and square images get the title over the bottom of the image; portrait images keep the title above. Recommended: 16:9, at least 2200px wide, subject near the centre (crops are taken from the middle) and the bottom-left fairly quiet (the title sits there).
- **Untitled posts** (old asides) are fine: the theme uses their first few words wherever a title is needed, except in Recent writing, which leaves them out.
- **Now page:** a page with the slug `now` shows when it was last updated under its title.

### Colours

Edit colourways in `theme.json` and `styles/*.json`, not in Site Editor → Styles. The switcher reads the theme files, so Styles panel colour edits are overridden once a visitor picks a colourway or has a dark system setting. In particular, don't pick Dusk in the Styles panel: it makes Dusk the base colours, and light-mode visitors then see Dusk with a "Switch to Dusk" toggle that does nothing on its first click.

## Development

### Code layout

- `inc/lib/`: pure PHP functions with no WordPress calls, covered by the PHPUnit tests.
- `inc/hooks/`: the WordPress wiring (filters and actions). Both folders are loaded automatically by `functions.php`.
- `inc/seasons.json`: the seasonal hills' calendar, read by `inc/lib/seasons.php`.
- `assets/css/`: one stylesheet per area, all enqueued automatically on the front end and in the editor.
- `assets/js/`: `rider.js` (the cyclist, homepage only), `footnotes.js` (footnote previews, posts with footnotes only) and `sushi.js`.
- `blocks/`: the theme's blocks (Writing timeline, Year rail, Style switcher), each registered from its `block.json`. They render on the server; `blocks/editor.js` gives them a live preview, layout variations and settings in the editor.
- `templates/`, `parts/`, `patterns/`, `styles/`: as in any block theme.
- `tools/share-card/`: source for the homepage share images of deansas.org and photos.deansas.org (not part of the theme). The comment in each file says how to render and use it.

No build step: edit and reload.

### Local development

```
composer install
composer test        # PHPUnit suite for the pure logic in inc/lib/ (PHPUnit 12 needs PHP 8.3+)
bin/build-zip.sh     # builds dist/peak.zip from the committed HEAD
```

The zip leaves out development files (tests, `bin/`, Composer files, this README); see `.gitattributes`.

### Deploying

Upload `dist/peak.zip` (Appearance → Themes → Add New → Upload), or connect this repository with WordPress.com GitHub Deployments, deploying to `wp-content/themes/peak`. Both sites' deployments are set to deploy manually, so merging to `main` doesn't change the live sites until a deployment runs.
