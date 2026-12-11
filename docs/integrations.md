# Integrations

| Framework / OpenApi object | Specification (separate openapi-file)                             | Specification info            | Tag                                                              | Tag info                                  | Action (endpoint + method)                                                                                 | Action parameters                                                                             | Action result |
|----------------------------|-------------------------------------------------------------------|-------------------------------|------------------------------------------------------------------|-------------------------------------------|------------------------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------------|---------------|
| Yii2                       | Module (`@alias` if present, folder name otherwise) / application | Module: `@description, @docs` | Controller: class name:  _CamelCaseController_  to  _camel-case_ | Controller: `@title, @description, @docs` | Controller's (child of `yii\web\Controller`) method or separate action (defined in controller `actions()`). See [HTTP method](#http-method). | Of class or method: `@alias, @auth, @param, @paramExample, @paramEnum, @paramFormat`          | `@result`     |
| Slim                       | All methods                                                       | None                          | All path parts to action but last one                            |                                           | Children of `App\Application\Actions\Action`                                                               | Of method `action` of Action class: `@alias, @param, @paramExample, @paramEnum, @paramFormat` | `@result`     |
| Laravel                    | All methods                                                       | None                          | All path parts to action but last one                            |                                           | Methods in children of `\Illuminate\Routing\Controller`                                                    | Of method of controller class: `@alias, @param, @paramExample, @paramEnum, @paramFormat`      | `@result`     |

## Yii2

- A scraper - [`\wapmorgan\OpenApiGenerator\Integration\Yii2CodeScraper`](../src/Integration/Yii2CodeScraper.php)

Will be parsed all application and modules controllers for inline and external actions:

| Yii2 entity                                                            | OpenApi entity                                        | id                                                                                           | phpDoc tags                                                             |
|------------------------------------------------------------------------|-------------------------------------------------------|----------------------------------------------------------------------------------------------|-------------------------------------------------------------------------|
| Every module                                                           | a specification (separate openapi-specification file) | @alias if present, folder name otherwise                                                     | @alias, @description, @docs                                             |
| Every controller                                                       | a section (tag in openapi terms)                      | class name: CamelCaseController to lower/case                                                | @title, @description, @docs                                             |
| Every controller action (`actionNNN()` method or entry in `actions()`) | an endpoint                                           | @alias if present, **NNNN** from `actionNNNN` name if inline, key from `actions()` otherwise | @alias, @auth, @httpMethod, @param, @paramExample, @paramEnum, @paramFormat, @result |

Options:
- `bool $scrapeModules`, `bool $scrapeApplication` - scan modules or/and application controllers
- `bool $scanControllerInlineActions`, `bool $scanControllerExternalActions` - scan inline or/and external actions in controllers
- `bool $useActionMarshallerAsResult` - use an external action's `marshaller` class as the response schema instead of the action's `@return` type. Disabled by default.
- `?string $marshallerBaseClass` - optionally identify a shared marshaller base class; when enabled, public implementation properties are excluded and `@property` tags describe the response fields.

For example, configure the scraper when the marshaller's PHPDoc describes the serialized response:

```php
class ApiScraper extends Yii2CodeScraper
{
    public bool $useActionMarshallerAsResult = true;
    public ?string $marshallerBaseClass = App\Components\Marshaller::class;
}
```

The scraper reads the `marshaller` action property (or its action configuration override). Its value must be a loadable class name, an object instance, or a Yii object configuration containing `class`. The action return type remains the fallback when no marshaller can be resolved.

### HTTP method

Place `@httpMethod` in the PHPDoc of the controller's inline action method or the external action's `run()` method. Yii2 routing and verb filters determine which methods the application accepts.

```php
/**
 * Update an item.
 * @httpMethod PATCH
 * @return bool
 */
```

Use one of `GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, `OPTIONS`, or `TRACE`. Values are case-insensitive. An empty value, an unsupported value, or repeated tags produce a warning and the scraper uses its usual method inference.

An explicit `GET` takes precedence over `CHANGE_GET_TO_POST_FOR_COMPLEX_PARAMETERS`. If the generator finds a request body, it omits the body and warns with the endpoint path. Explicit query, path, header, and cookie parameters remain in the operation.

## Slim

- A scraper - [`\wapmorgan\OpenApiGenerator\Integration\SlimCodeScraper`](../src/Integration/SlimCodeScraper.php)

## Laravel

- A scraper - [`\wapmorgan\OpenApiGenerator\Integration\LaravelCodeScraper`](../src/Integration/LaravelCodeScraper.php)
