# eugeneerg/collections-symfony

Интеграция [eugeneerg/collections](https://github.com/EugeneErg/Collections) с [Symfony](https://symfony.com): неизменяемые типизированные коллекции в Serializer и в `dump()`.

[English version](README.md) · [Документация](https://eugeneerg.github.io/collections-docs/)

## Зачем

Symfony Serializer превращает коллекцию в JSON сам, а обратно — не умеет: `ObjectNormalizer` читает JSON-список как свойства объекта и молча возвращает пустую коллекцию, а с generic-PHPDoc передаёт в конструктор обычный массив. Атрибута или тега для этого нет. `CollectionDenormalizer` это исправляет.

`dump()` показывает рядом с элементами внутренние хеши коллекции. `CollectionCaster` оставляет только элементы.

## Установка

```bash
composer require eugeneerg/collections-symfony
```

PHP 8.2+, Symfony 6.4, 7 или 8.

## Serializer

В приложении Symfony с автоконфигурацией зарегистрируйте сервис: он получит тег `serializer.normalizer` и будет работать раньше `ObjectNormalizer`:

```yaml
# config/services.yaml
services:
    EugeneErg\Collections\Symfony\Serializer\CollectionDenormalizer: ~
```

Без фреймворка поставьте его перед `ObjectNormalizer`:

```php
$serializer = new Serializer(
    [new CollectionDenormalizer(), new BackedEnumNormalizer(), new DateTimeNormalizer(), new ObjectNormalizer()],
    [new JsonEncoder()],
);

$users = $serializer->deserialize('[{"name":"Ann"}]', Users::class, 'json'); // Users
```

Коллекции работают везде, куда доходит сериализатор: как корневой тип, как типизированное свойство DTO, в `#[MapRequestPayload]`.

- Каждый элемент сериализатор денормализует в тип, объявленный коллекцией, поэтому enum, даты и ваши объекты идут через свои нормализаторы. Вложенные коллекции (`ImmutableMap<string, Users>`) тоже собираются.
- Для объединения классов (`Cat|Dog`) классы пробуются по порядку, побеждает первый, который удалось собрать. `Users|null` принимает `null` как есть.
- Коллекция собирается своей фабрикой: типы элементов и инварианты проверяются.
- Неверные данные становятся `NotNormalizableValueException` с путём (`order.lines[2]`). С `COLLECT_DENORMALIZATION_ERRORS`, как в `#[MapRequestPayload]`, это ошибка поля, как любая другая. Исключения ваших инвариантов не оборачиваются: переводить их — дело вашего домена.

Для сериализации ничего не нужно: коллекции реализуют `JsonSerializable` и итерируемы.

## dump()

Настраивать нечего: если установлен `symfony/var-dumper`, кастер регистрирует автозагрузчик Composer, и `dump()`, профайлер и панель отладки показывают

```
App\Users {#12
  count: 2
  items: array:2 [ … ]
}
```

Если вы создаёте клонеры раньше, чем отработал автозагрузчик, вызовите `CollectionCaster::register()` или передайте `CollectionCaster::CASTERS` в `VarCloner::addCasters()`.

## Версии

[Семантическое версионирование](https://semver.org/lang/ru/). Публичный API — два класса выше и `CollectionCaster::CASTERS`.

## Разработка

```bash
composer check   # стиль кода, PHPStan, тесты
```

CI ещё гоняет тесты на PHP 8.2–8.5 с самыми низкими и самыми высокими зависимостями и мутационное тестирование Infection со 100% MSI.

## Лицензия

MIT, см. [LICENSE](LICENSE).
