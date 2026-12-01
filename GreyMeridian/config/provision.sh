#!/bin/bash

set -euo pipefail
shopt -s inherit_errexit

WP_PATH="${1:-/var/www/greymeridian}"

wp_cmd() {
    sudo -u www-data wp --path="$WP_PATH" "$@"
}

ensure_page() {
    local title="$1"
    local slug="$2"
    local template="${3:-default}"
    local id

    id=$(wp_cmd post list \
        --post_type=page \
        --post_status=publish,draft,pending,private \
        --name="$slug" \
        --field=ID)

    if [[ -z "$id" ]]; then
        id=$(wp_cmd post create \
            --post_type=page \
            --post_title="$title" \
            --post_name="$slug" \
            --post_status=publish \
            --porcelain)
    elif [[ ! "$id" =~ ^[0-9]+$ ]]; then
        echo "Error: Multiple matching pages for $slug" >&2
        return 1
    fi

    if [[ "$(wp_cmd post get "$id" --field=post_title)" != "$title" ]]; then
        wp_cmd post update "$id" --post_title="$title" >&2
    fi


    if [[ "$(wp_cmd post get "$id" --field=post_status)" != "publish" ]]; then
        wp_cmd post update "$id" --post_status=publish >&2
    fi


    wp_cmd post meta update "$id" \
        _wp_page_template "$template" >&2

    echo "$id"
}

# Verify the installation and active theme.
wp_cmd core is-installed

if [[ "$(wp_cmd option get stylesheet)" != "greymeridian" ]]; then
    echo "Error: GreyMeridian is not the active theme." >&2
    exit 1
fi

# Register portfolio pages.
HOME_ID=$(ensure_page "Home" "home")
ABOUT_ID=$(ensure_page "About Me" "about")
PROJECTS_ID=$(ensure_page "Projects" "projects")
DEMOS_ID=$(ensure_page "Demos" "demos")
JOURNAL_ID=$(ensure_page "Journal" "journal")
CONTACT_ID=$(ensure_page "Contact Me" "contact")

# Register interactive application pages.
GAME_ID=$(ensure_page \
    "Word Guessing Game" \
    "guessing-game" \
    "templates/guessing-game.php")

TRAIL_ID=$(ensure_page \
    "Okanagan Trail Explorer" \
    "trail-explorer" \
    "templates/trail-explorer.php")

# Configure the homepage and posts page.
wp_cmd option update page_on_front "$HOME_ID"
wp_cmd option update page_for_posts "$JOURNAL_ID"
wp_cmd option update show_on_front page

echo "GreyMeridian page provisioning complete."

# Ensure the primary navigation menu exists.
MENU_NAME="Primary Navigation"
MENU_SLUG="primary-navigation"

MENU_ID=$(wp_cmd menu list \
    --fields=term_id,slug \
    --format=csv |
    awk -F, -v slug="$MENU_SLUG" '$2 == slug {print $1}')

if [[ -z "$MENU_ID" ]]; then
    MENU_ID=$(wp_cmd menu create "$MENU_NAME" --porcelain)
fi

# Register a page as a navigation item without duplication.
ensure_menu_item() {
    local page_id="$1"
    local position="$2"
    local parent_id="${3:-0}"
    local item_id

    item_id=$(wp_cmd menu item list "$MENU_ID" \
        --fields=db_id,object_id,object,type \
        --format=csv |
        awk -F, -v id="$page_id" \
            '$2 == id && $3 == "page" && $4 == "post_type" {print $1}')

    if [[ -z "$item_id" ]]; then
        item_id=$(wp_cmd menu item add-post \
            "$MENU_ID" "$page_id" \
            --position="$position" \
            --parent-id="$parent_id" \
            --porcelain)
    elif [[ ! "$item_id" =~ ^[0-9]+$ ]]; then
        echo "Error: Duplicate menu items for page $page_id" >&2
        return 1
    fi

    echo "$item_id"
}

# Establish the primary navigation hierarchy.
ensure_menu_item "$HOME_ID" 1
ensure_menu_item "$ABOUT_ID" 2
ensure_menu_item "$PROJECTS_ID" 3

DEMOS_MENU_ID=$(ensure_menu_item "$DEMOS_ID" 4)

ensure_menu_item "$GAME_ID" 5 "$DEMOS_MENU_ID"
ensure_menu_item "$TRAIL_ID" 6 "$DEMOS_MENU_ID"

ensure_menu_item "$JOURNAL_ID" 7
ensure_menu_item "$CONTACT_ID" 8

wp_cmd menu location assign "$MENU_ID" primary

echo "GreyMeridian navigation provisioning complete."

# Configure the functional footer widgets.

CONFIG_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

wp_cmd eval-file "$CONFIG_DIR/provision-widgets.php"

# Configure the contact form.

wp_cmd eval-file "$CONFIG_DIR/provision-contact.php"
