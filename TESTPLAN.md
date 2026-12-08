# Manual test plan

Start with a freshly seeded database (`php database/seed.php`). Password for all demo users is `password`.

| # | Scenario | Steps | Expected | OK? |
|---|---|---|---|---|
| 1 | Register | `/register`, valid data, role *reader* | Redirect to login with success message | ☐ |
| 2 | Duplicate email | Register again with `alice@example.com` | Validation error, no new user | ☐ |
| 3 | Weak input | Register with bad email / 3-char password / mismatch | Field errors shown, form keeps values | ☐ |
| 4 | Login / logout | Log in as reader, then Log out | Navbar shows name + role, then Log in link | ☐ |
| 5 | Wrong password | Log in with a bad password | Generic "Invalid email or password" | ☐ |
| 6 | Auth guard | As guest open `/dashboard`, `/posts/create`, `/admin` | Redirect to login | ☐ |
| 7 | Role guard | As reader open `/posts/create` and `/admin` | 403 page | ☐ |
| 8 | Create post | As Alice: New post, title/body, tags, category, status *published*, JPG cover | Post appears on home page with cover | ☐ |
| 9 | Draft privacy | Save a post as *draft*; log out; open its URL | 404 for guests; visible to Alice and admin | ☐ |
| 10 | Edit own post | Alice edits her post | Changes saved | ☐ |
| 11 | Cross-user edit | As Bob open `/posts/1/edit` (Alice's) | 403 | ☐ |
| 12 | Admin edits all | As admin edit Alice's post | Allowed | ☐ |
| 13 | Delete post | Delete from dashboard (confirm dialog) | Post, its comments and cover file gone | ☐ |
| 14 | AJAX comment | As reader open a post, add a comment | Appears instantly, **no page reload**, counter +1 | ☐ |
| 15 | Empty comment | Submit blank comment | Inline error, nothing saved | ☐ |
| 16 | Delete comment | Reader deletes own comment; Bob (non-owner) cannot see delete | Allowed only for author/post author/admin | ☐ |
| 17 | Live search | Type `sql` in the home search box | List updates while typing, count text updates | ☐ |
| 18 | Filters | Choose category *PHP*, then tag *security* | Only matching posts | ☐ |
| 19 | Admin | Add/delete a category and tag; change a user's role | Saved; cannot change own role | ☐ |
| 20 | JSON feed | Open `/api/posts` | JSON with latest published posts only | ☐ |

## Security self-check

| Check | How | Expected | OK? |
|---|---|---|---|
| SQL injection | Search `' OR 1=1 --` | 0 results, no error | ☐ |
| XSS in title | Create post titled `<script>alert(1)</script>` | Shown as text, nothing executes | ☐ |
| XSS in comment | Comment `<img src=x onerror=alert(1)>` | Shown as text | ☐ |
| CSRF | In dev tools delete the `_csrf` hidden field, submit any form | 419 error page | ☐ |
| Password hashing | `sqlite3 storage/database.sqlite "select password_hash from users"` | Values start with `$2y$` | ☐ |
| IDOR | Change the id in `/posts/{id}/edit` to another author's post | 403 | ☐ |
| Bad upload | Upload `shell.php`, a renamed `.txt`, a 5 MB image | Rejected with message | ☐ |
