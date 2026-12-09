---
sidebar_position: 4
sidebar_label: Filtering Results
---

# Filtering Results

You can filter the results of a query using the `IteratorFilter` class. This class simplifies creating filters 
for use with an `Iterator`. It is a standard feature across all AnyDataset implementations.

## Basic Usage

```php
<?php
// Create the IteratorFilter instance
$filter = new IteratorFilter();
$filter->and('field', Relation::Equal, 10);

// Create the Dataset
$dataset = new AnyDataset($file);

// get the iterator
$iterator = $dataset->getIterator($filter);

// This will return an iterator with only the rows where the field is equal to 10
```

:::info
The `IteratorFilter` class is a standard feature across all AnyDataset implementations, making it easy to filter data from any source (databases, XML, JSON, arrays, etc.) using the same interface.
:::

## Available Relations

The `IteratorFilter` class supports the following relations from the `Relation` enum:

| Relation                          | Description                                 |
|-----------------------------------|---------------------------------------------|
| `Relation::Equal`                 | Field equals the value                      |
| `Relation::NotEqual`             | Field does not equal the value              |
| `Relation::GreaterThan`          | Field is greater than the value             |
| `Relation::LessThan`             | Field is less than the value                |
| `Relation::GreaterThanOrEqualTo` | Field is greater than or equal to the value |
| `Relation::LessThanOrEqualTo`    | Field is less than or equal to the value    |
| `Relation::Contains`              | Field contains the value (substring match)  |
| `Relation::StartsWith`           | Field starts with the value                 |
| `Relation::In`                    | Field value is in the provided array        |
| `Relation::NotIn`                | Field value is not in the provided array    |
| `Relation::IsNull`               | Field value is null                         |
| `Relation::IsNotNull`           | Field value is not null                     |

## Filter Methods

The `IteratorFilter` class provides the following methods:

| Method                                                                                                 | Description                                                      |
|--------------------------------------------------------------------------------------------------------|------------------------------------------------------------------|
| `and(string $name, Relation $relation, mixed $value = null)`                                           | Adds an AND condition to the filter                              |
| `or(string $name, Relation $relation, mixed $value)`                                                   | Adds an OR condition to the filter                               |
| `startGroup(string $name, Relation $relation, mixed $value)`                                           | Starts a group of conditions with the first condition            |
| `endGroup()`                                                                                           | Ends a group of conditions                                       |
| `match(array $array)`                                                                                  | Applies the filter to an array of rows and returns matching rows |
| `format(IteratorFilterFormatter $formatter, array &$params = [])`                                     | Formats the filter for use with a specific formatter (e.g., XPath) |
| `getRawFilters()`                                                                                      | Returns the internal list of conditions                          |

## Complex Conditions with AND / OR

For more complex queries, you can use the `and`, `or`, `startGroup`, and `endGroup` methods to combine conditions.

The conditions follow the SQL rules: `and` binds tighter than `or`, so `a and b or c` is `(a and b) or c`.
A group (`startGroup` ... `endGroup`) that comes after another condition is joined to it with `and`.
The same rules apply when the filter runs in memory and when it is translated to SQL or XPath.

### Example: Simple AND/OR Conditions

```php
<?php
$filter = new IteratorFilter();
$filter->and('field1', Relation::Equal, 10);
$filter->and('field2', Relation::GreaterThan, 20);
$filter->or('field3', Relation::Contains, 'test');

// This will match rows where:
// (field1 = 10 AND field2 > 20) OR field3 contains 'test'
```

### Example: Grouped Conditions

If we want to filter the rows where the field is equal to 10 **or** 2, **and** the field2 is equal to 20:

```text
(field = 10 OR field = 2) AND field2 = 20
```

We can do this:

```php
<?php
$filter = new IteratorFilter();
$filter->startGroup('field', Relation::Equal, 10);
$filter->or('field', Relation::Equal, 2);
$filter->endGroup();
$filter->and('field2', Relation::Equal, 20);

$iterator = $dataset->getIterator($filter);
```

The group can also come after the condition. This gives the same result:

```php
<?php
$filter = new IteratorFilter();
$filter->and('field2', Relation::Equal, 20);
$filter->startGroup('field', Relation::Equal, 10);
$filter->or('field', Relation::Equal, 2);
$filter->endGroup();

// field2 = 20 AND (field = 10 OR field = 2)
```

### Example: NULL Checking

To filter for rows where a field is null or not null:

```php
<?php
$filter = new IteratorFilter();
// Find rows where email is null
$filter->and('email', Relation::IsNull);

// Or find rows where email is not null
$filter->and('email', Relation::IsNotNull);
```

## Using with Different Formatters

The `IteratorFilter` can be used with different formatters to generate XPath or other query formats:

```php
<?php
// Create a filter
$filter = new IteratorFilter();
$filter->and('name', Relation::Contains, 'John');
$filter->and('age', Relation::GreaterThan, 30);

// Format for XPath (useful when working with XML datasets)
$params = [];
$xpath = $filter->format(new IteratorFilterXPathFormatter(), $params);
// Result: "/anydataset/row[contains(field[@name='name'], 'John') and field[@name='age'] > 30]"

// The base IteratorFilterFormatter can be used for custom formatting
$formatted = $filter->format(new IteratorFilterFormatter(), $params);
// Result: "str_contains(%name, 'John') and %age > 30"
```

## Static Factory Method

You can also use the static factory method to create a new instance:

```php
<?php
$filter = IteratorFilter::getInstance()
    ->and('field1', Relation::Equal, 10)
    ->and('field2', Relation::GreaterThan, 20);
```


