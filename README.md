# RapDv
[RapDv - Rapid Development Framework](https://rapdv.com) v2.0.0

Build web applications quickly. [Docs](https://rapdv.com/docs).

## Examples
- [Starter App](https://github.com/RapDv-com/rapdv-starter-app)  
- [Blog with CMS](https://github.com/RapDv-com/rapdv-cms)  

## Back-end technologies
- PHP 8.4+
- Plain PHP for HTML, written in page methods
- MariaDB + [Eloquent ORM](https://laravel.com/docs/eloquent)
- [PHPMailer](https://github.com/PHPMailer/PHPMailer) for emails
- [league/oauth2-google](https://github.com/thephpleague/oauth2-google) for logging in with Google
- [PHPUnit](https://phpunit.de) for tests

## Front-end technologies
- JavaScript modules, without a build step
- CSS
- Bootstrap
- Bootstrap Icons
- NProgress
- Pjax

## Install dependencies
RapDv is used as a submodule of an app. Install all dependencies in the app with: `composer install`  

Front-end libraries are included in `client/libs`, so there is nothing to install or build.

## Test this library
In the app: `php rapdv test`

## Architecture
Server dependencies are in `composer.json` and are installed to `vendor` in the app.  

Both client and server consist of modular structure. 
That means certain folder structure:

client/  
  ├── app/  
  ├── elements/  
  ├── libs/  
server/  
  ├── ui/  
  
  
Folders functions:  
`app` - Consist of main application, server or client. It basically wires all elements together.  
`elements` - Independent elements.  
`libs` - Front-end libraries: Bootstrap, Bootstrap Icons, NProgress and Pjax.  
`ui` - UI components: functions returning HTML, e.g. `<?= Input(name: "email", required: true) ?>`.  

### Cache busting
Client files are served from paths with an ID, e.g. `/static/{id}/client/App.js`.
- In development, the ID changes on every request, so the browser always loads the latest files. Edit, refresh and see changes.
- In production, the ID is the current git commit, so files are cached for as long as the code doesn't change. You can set it with `CLIENT_FILES_ID` instead.

### Coding style
- Every file needs to have name in PascalCase and be a class. UI components are the exception: each one is a function with the name of its file, e.g. `Input()` in `ui/Input.php`.
- All code should be written in an object-oriented way, and all functions should be methods of a class, except UI components
- Write the HTML of a page in its own methods, next to its logic. Don't separate views from pages.
- Don't use variables with single letter names, except for loop counters or common helper patterns like translations. Use descriptive names for variables and functions.
- Don't use magic numbers, use constants with descriptive names instead.
- No callback hell. Keep the code flat: return early, and use `async`/`await` on the client.
- Use code comments only where absolutely necessary. In all cases, try to document code by using clear, descriptive names.
- Keep your code as simple as possible

## What changed in v2.0.0
RapDv v2 is rewritten from TypeScript and Node.js to PHP, keeping the same structure of apps.
- Server: PHP instead of Node.js and TypeScript. `server/App.tsx` is now `server/App.php`, with the same methods.
- Views: HTML is written with plain PHP in page methods, instead of React. There are no separate view files.
- Components: functions returning HTML, e.g. `<?= Input(name: "email", required: true) ?>`. Components wrapping other elements get them as `children: [...]`.
- `List` is now `ListTable`, because `list` is reserved in PHP. Page links are rendered with `Pagination()`, and `Paginator::getFromPosition()` still calculates the current page.
- Database: Eloquent ORM instead of Sequelize. `addCollection()` is now `addModel()`. `migration:generate` was removed, write migrations in SQL.
- Forms: `Form::getParams()` reads validation rules from the rendered form HTML.
- Client: JavaScript modules instead of TypeScript and Parcel. There is no build step, and no `dist` folder.
- Styles: CSS instead of SCSS.
- Commands: `php rapdv ...` instead of `npm run ...`.
- Recurring tasks run in a separate process: `php rapdv tasks`.
- PostgreSQL and CockroachDB connectors were removed. RapDv v2 uses MariaDB.

---

### Creator

Crafted with care at **[Digital Jetty](https://digitaljetty.com)** - Software design and development company.  
Need a hand with your next project? [Get in touch](https://digitaljetty.com/services).
