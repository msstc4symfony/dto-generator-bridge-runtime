# Заметки по dto-generator-bridge-runtime

Создан 2026-10-11 (UTC) выносом `src/Runtime` из моста (спецификация — в мосте,
`docs/internal/specs/2026-10-11-runtime-and-build-mode-design.md`, §2).

## Устройство

- `src/` (слой Runtime): `AdditionalProperties`, `AdditionalPropertiesNormalizer`, `ClassLayout` — без изменений
  из `src/Runtime` моста (в релиз моста не попадали: `spread` вышел бы в 1.2). Namespace `Msstc4Symfony\DtoGeneratorBridge\Runtime\` не менять: его FQCN пишет
  сгенерированный код.
- `src/Bundle` (слой Bundle, зависит от Runtime): `DtoGeneratorRuntimeBundle` → `DtoGeneratorRuntimeExtension`
  (алиас `dto_generator_runtime`, пустая `Configuration` — любой ключ ошибка) → `Normalizers::register()`;
  `DropOrphanNormalizerPass` — приоритет 1 в BEFORE_OPTIMIZATION, т. е. перед `SerializerPass` (0).
- Мост 1.2+ вызывает тот же `Normalizers::register()` и добавляет тот же pass: оба бандла вместе дают одно
  определение, второй pass ничего не делает.

## Подводные камни

- `excludePaths` — в `phpstan-baseline.neon`: `phpstan.dist.neon` стандарт требует побайтно. После `phpstan -b`
  вернуть исключения руками.
- Конфликта с мостом нет: ни один релиз моста не содержал `src/Runtime` (1.1.0 — без `spread`).
- Нормалайзер грузится только на PHP 8.0+ (нативный `mixed`); на 7.4 пакет ставится рядом с мостом, и
  `Normalizers` ничего не регистрирует (`class_exists(WeakMap::class)`). Ветку проверяет задание CI
  «Bundle on PHP 7.4» (Symfony 5.4) — стандартная матрица идёт только на PHP 8.
- Тесты бандла с ядром Symfony — `tests/Integration` (`@coversNothing`: загрузка ядра дольше таймаута Infection);
  те же места покрыты юнит-тестами на голом `ContainerBuilder`.
- `bundle-standard` требует `extra.symfony.require` (значение не проверяет): `^5.4|^6.4|^7.0|^8.0`.
- Стандарт: `checks.yml` → `@v3.1.0` (с 2026-10-22 UTC), профиль `php74`; у записей `symfony-versions` поле `php` (8.2, у Symfony 8 — 8.4) отсекает невозможные ячейки матрицы PHPUnit.

## Constraints (1.1, 2026-10-12 UTC)

- `src/Constraints`: `DependentRequired`, `Property`, `Present` (класс), `Keys`, `Contains`, `PatternProperty`, `IfThenElse`, `Not` (`Composite`) + валидаторы; `PropertyKey` (чтение свойств через `(array)`) и `Conjunction` (ветка `IfThenElse`: до Symfony 7.3 `getCompositeOption()` — одна строка) — `@internal`; PHP 7.4 + Symfony 5.4–8. В `phpstan.dist.neon` исключены (baseline `excludePaths`), анализируются `phpstan-symfony.neon`; `Attribute` разрешён в `src/Constraints/*` (`phpstan-php74.neon`).
- Ловушки Rector (шаблон стандарта, менять нельзя): параметр `$payload` получил бы нативный `mixed` (ParamTypeByParentCallTypeRector) — конструкторы без `payload`; `protected static $errorNames` → `private static array` (ломает 5.4) — его нет, имена ошибок только с 6.1. `@param mixed $value` у `validate()` Rector удаляет, PHPStan требует тип — используется `@phpstan-param mixed`. Строки FQCN Rector превращает в `::class` — имена загрузчиков валидатора в тестах собираются конкатенацией (`Validates::loader()`).
- `ContainsValidator` пишет нарушение в контекст, взятый в начале `validate()`: на 5.4 вложенный `Contains` переинициализирует общий экземпляр валидатора (до Symfony 8.1; с 8.1 контекст передаёт `validateInContext()`) — восстановление `$this->context` было бы эквивалентным мутантом на 8.
- `DependentRequiredValidator`, `PropertyValidator`, `PresentValidator` читают свойства через `PropertyKey` (`(array)`-приведение, без `setAccessible`, устаревшего в 8.5; порядок ключей — ниже); неинициализированное (есть `property_exists`) — не задано.
- Сообщения с `word:` в начале переводчик Symfony принимает за метку plural-формы — в тестах сообщения без двоеточия после первого слова.
- `AnnotationsTest` — Doctrine `AnnotationLoader` (Symfony < 7); CI-задание PHP 7.4 ставит `doctrine/annotations:^1.13` и гоняет `tests/Unit/Constraints`.
- CI-уроки (2026-10-12 UTC): тесты `tests/Unit/Constraints` пропускаются без `symfony/validator` (задание «without optional libraries», `Validates::setUp()`); Symfony 5.4 на PHP 8.5 вызывает `ReflectionProperty::setAccessible()` в `PropertyMetadata` — тесты с метаданными валидируют через `Validates::validateMapped()`, пропуская устаревания из `vendor/`; ячейка lowest брала `symfony/translation-contracts` 2.5.0 с неявным nullable (fatal на PHP 8.4) — в `composer-ci.json` `^2.5.3 || ^3.5`.
- Symfony 8 (`ClassMetadata::checkConstraint()`) требует, чтобы всё внутри классового `Composite` было классовым (обход `getNestedConstraints()`): `Property` возвращает оттуда `[]` — его вложенные проверяют значение свойства. Группы до вложенных доходят через `addImplicitGroupName()`, который читает опцию композита напрямую.
- `IfThenElse` без групп берёт группы вложенных и требует, чтобы каждый вложенный был во всех: иначе `if` выполнялся бы по части схемы. Валидатор, как `Contains`, берёт контекст в начале `validate()`. `Not` (1.2) устроен так же: одна опция `constraints` (без `Conjunction`), группы из вложенных; на классе нарушение — в корне объекта (Symfony проверяет constraint'ы класса раньше свойств).
- Матрица: `scratchpad/runtime-matrix.sh <symfony> <php-image>`, задание PHP 7.4 — `scratchpad/runtime-php74.sh` (`composer require` validator 5.4 + doctrine/annotations, как CI).
- Symfony 8.1 объявил устаревшими `ConstraintValidatorInterface::validate()`/`initialize()` в пользу `validateInContext()`. Проверено 2026-10-13 UTC на 8.1.8: базовый `ConstraintValidator::validateInContext()` ставит контекст и вызывает наш `validate()` (в базовом классе он абстрактный, не устаревший); предупреждение есть только при переопределении `initialize()`, которого у нас нет. Менять нечего до Symfony 9 — там, вероятно, придётся реализовать `validateInContext()` (и тогда контекст можно брать из параметра, а не захватывать).
- `PropertyKey::find()`: сначала protected и public (они исключают приватное свойство того же имени в самом классе, но не у родителя), затем приватные — от класса к родителям (ревью G2, CR-014).
- `Not` (как `if` у `IfThenElse`) считает значение подходящим, если вложенные не дали нарушений; constraint Symfony на значении чужого типа даёт нарушение (`Length` на массиве), и `not` тогда молчит. Мост пишет `not` только из подсхем, где слова одного вида стоят при известном скалярном типе или при `Type` (`Subschema`), так что расхождения нет. `null` не проверяется: `not: {type: 'null'}` бессилен (решение моста — `null` = отсутствие).
- `composer-ci.json` держит `webmozart/assert: ^1.11 || ^2.0` (2026-10-22 UTC): с bundle-standard v3 ячейка prefer-lowest идёт на PHP 8.2, где `reflection-docblock` 5.6.0 тянет `webmozart/assert` 1.9.1 с deprecation «Use of "static" in callables»; PHPUnit 9 (`convertDeprecationsToExceptions`) превращает её в исключение, `PhpDocExtractor` его глотает, и `array<string, Owner>` денормализуется массивами — падают тесты `AdditionalPropertiesNormalizerTest`. В приложении этого нет.

## CollectionNormalizer (1.4, 2026-10-26 UTC)

- Спецификация: `~/PhpstormProjects/msstc4php/dto-generator/docs/internal/specs/2026-10-26-collections-design.md` §4.
- Берёт значение только при ключе контекста `dto_generator_collection = {class, item}` (его пишет Symfony-мост через
  `#[Context]` свойства) и только для `class === $type` / `$data instanceof class` (подкласс тоже пишется); поэтому `getSupportedTypes()`
  — `['object' => false]` (не кэшируется). Перед элементами ключ из контекста убирается.
- Скаляры (`int`, `float`, `string`, `bool`) проверяет сам: у Serializer нет нормализатора встроенных типов;
  `float` принимает int и делает float. Остальное — `denormalize($value, item)` с `deserialization_path` вида
  `prices[0]`, ошибки — `NotNormalizableValueException::createForUnexpectedDataType(..., true)`.
- Сборка (`builder()`, кэш по классу в `$builders`): публичный статический `fromArray()`, иначе публичный конструктор
  неабстрактного класса; первый параметр — список (без типа, `array`, `iterable`, `mixed`, union с ними; не variadic —
  `Tag ...$t` взял бы список целиком), остальные необязательны. Тип читается как строка `(string) $type`:
  `ReflectionUnionType` запрещён `phpstan-php74.neon`. `\InvalidArgumentException` (dto-collection `ElementTypeMismatch`)
  из сборки → NNVE с `previous`, `canUseMessageForUser=false`; прочие `\Error` — баг класса, летят как есть [решение: контракт «отказ данных = InvalidArgumentException» описан в docblock и README; коллекция с `mixed`-элементами, бросающая TypeError/ValueError, даёт 500, а `InvalidElementType` dto-collection — NNVE, хотя это баг объявления: различать без зависимости от dto-collection нельзя]; абстрактный
  класс и параметр по ссылке отвергаются при выборе стратегии; `fromArray()`,
  вернувший не экземпляр, → NNVE (конструктор не подставляется). Без конструктора PHP молча проглотил бы аргументы. Чтение: публичный нестатический `toArray()` без обязательных параметров (`reader()`, через ReflectionMethod — `__call` и
  приватный метод не в счёт; массив или Traversable),
  иначе `iterator_to_array($data, false)`; пустой список — `[]` до Serializer (`empty_array_as_object` дал бы
  ArrayObject); не массив от Serializer — `LogicException`.
- `item` проверяется в `denormalize()` (скаляр, `mixed`, класс/интерфейс; `[]` — только у класса: у ArrayDenormalizer
  нет типа для списка скаляров), иначе
  `InvalidArgumentException` — ошибка конфигурации, а не данных. `supports*` его не проверяют, чтобы ошибка была
  понятной, а не уходила в ObjectNormalizer.
- XML/CSV не поддерживаются (одиночный элемент и строки-числа) — записано в README.
- `get_debug_type()` запрещён `phpstan-php74.neon` (пакет обязан грузиться на 7.4) — свой `typeOf()`.
  Файл в `excludePaths` baseline и в `paths` `phpstan-symfony.neon`, как `AdditionalPropertiesNormalizer`.

### Подводные камни инструментов (2026-10-27 UTC)

- `make check` не запускает `phpstan-symfony.neon`, а CI запускает (`.github/workflows/checks.yml`): проверять вручную
  `vendor/bin/phpstan analyse -c phpstan-symfony.neon`. Там же видно: `denormalize()` должен оставаться `: mixed`
  (условный return интерфейса), `@return object` в PHPDoc конфликтует.
- Rector (deadCode) вырезает из фикстур «неиспользуемые» параметры, конструкторы и приватные фабрики —
  `tests/Fixture/Collection` в `withSkip`. php-cs-fixer удаляет `@var mixed`/`@param mixed` — в фикстурах писать
  конкретный PHPDoc (`list<mixed>`), а параметры использовать (иначе phpstan-symfony: unused parameter).

## Дискриминаторы и Serializer 7.4.26 / 8.1.14 / 8.2.1 (1.4.1, 2026-12-22 UTC)

- В этих патчах (и далее) появился приватный `AbstractObjectNormalizer::getDiscriminatorTypes()`: Symfony пишет type-ключ
  **каждой** карты интерфейса/родителя, которая перечисляет класс (`getMappedObjectType($class) !== null`), плюс самой
  внутренней (её значение может быть `null`) — и ставит их первыми. 5.4, 6.4 (вплоть до 6.4.53), 7.4.≤25, 8.0, 8.1.≤13,
  8.2.0 пишут только внутреннюю. Версию нормалайзер определяет `ReflectionClass::hasMethod('getDiscriminatorTypes')`
  (видит и private); `writtenFor()` повторяет набор Symfony.
- Тесты версионные: пары тестов с `markTestSkipped` по `writesEveryDiscriminator()`; Hamster/Square — одинаковы везде.
  Старый путь проверять вручную: копия, `composer remove --dev --no-update roave/security-advisories deptrac/deptrac
  infection/infection`, `composer require --no-update symfony/serializer:7.4.25 …` (framework-bundle/property-*/validator
  той же ветки), `composer update --no-security-blocking` — иначе резолвер не уходит со свежих версий.
- Infection идёт на новейшем Serializer: ветка, нужная только старому (`array_flip` ключей читаемой базы в
  `denormalize()`), там эквивалентна — вынесена в отдельный statement с `@infection-ignore-all` (`infection.json5`
  стандарт требует побайтно, исключения в конфиг не положить).
- `phpstan -c phpstan-symfony.neon` на локе с Symfony 8.2 даёт 5 ошибок (`NameConverterInterface::normalize()` с
  1 обязательным параметром, `$context` без типа в анонимном конвертере теста) — есть и до 1.4.1; CI-задание
  «Runtime checks» зелёное.
- Не сделано (ревью CR-010): вынести разбор дискриминаторов (`mapping`/`mappedBy`/`writtenFor`/`typeKeysOf`) в
  `@internal` класс — файл ~340 строк.
