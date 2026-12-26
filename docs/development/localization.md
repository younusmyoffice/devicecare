# Translation workflow

Public text uses English string keys and lang/hi.json. The language switch stores a session choice. Wrap new labels, errors and accessible names with Laravel translation helpers. Preserve placeholders such as :brand and :hours, along with singular and plural meaning.

To add a locale, supply a JSON dictionary, extend the allowlists in routes/web.php and app/Http/Middleware/SetLocale.php, update the selector in resources/views/components/site/topbar.blade.php and check HTML language attributes. Extend HindiCoverageTest with equivalent checks for the new dictionary. Test a real booking in both languages. Obtain native-speaker review for service and payment wording. Staff panels, stored content and PDFs need separate review.
