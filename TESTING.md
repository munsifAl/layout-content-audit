# Staging acceptance checklist

- Install the ZIP on WordPress 6.2+ with Elementor activated.
- Create a draft page: nested container, H1 then H3, image with blank alt, button with blank URL. Run the audit and verify review cues.
- Change the heading to H2, supply meaningful alt when appropriate and a destination. Save, re-scan and verify resolved findings disappear.
- Test empty images, dynamic image widgets, headings from the theme, intentional anchor links and decorated images; review false positives manually.
- Export a CSV; check rows and completeness flag.
- Use an account without edit_others_posts: menu and direct page/download must be inaccessible. Test an editor without edit access to a specific page.
- Verify existing Elementor page content is unchanged and deactivation leaves no plugin settings.
- Test a malformed saved document and a large document in staging.
- Report compatibility results rather than claiming versions tested without evidence.
