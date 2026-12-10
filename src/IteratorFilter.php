<?php

namespace ByJG\AnyDataset\Core;

use ByJG\AnyDataset\Core\Enum\Relation;

class IteratorFilter
{
    /**
     * Filter array structure constants
     */
    private const OPERATOR = 0;
    private const FIELD = 1;
    private const RELATION = 2;
    private const VALUE = 3;
    
    /**
     * Logical operators
     */
    private const AND_OPERATOR = " and ";
    private const OR_OPERATOR = " or ";
    private const OPEN_GROUP = "(";
    private const CLOSE_GROUP = ")";

    /**
     * @var array
     */
    private array $filters;

    /**
     * IteratorFilter Constructor
     */
    public function __construct()
    {
        $this->filters = [];
    }

    /**
     * @return IteratorFilter
     */
    public static function getInstance(): IteratorFilter
    {
        return new IteratorFilter();
    }

    /**
     * @param array $array
     * @return RowInterface[]
     */
    public function match(array $array): array
    {
        if (count($this->filters) === 0) {
            return $array;
        }

        $returnArray = [];
        foreach ($array as $row) {
            if ($this->evaluateRow($row)) {
                $returnArray[] = $row;
            }
        }

        return $returnArray;
    }

    /**
     * Get the filter
     *
     * @param IteratorFilterFormatter $formatter
     * @param array $params
     * @return string
     */
    public function format(IteratorFilterFormatter $formatter, array &$params = []): string
    {
        return $formatter->format($this->filters, $params);
    }


    /**
     * @param RowInterface $row
     * @return bool
     */
    private function evaluateRow(RowInterface $row): bool
    {
        $position = 0;
        return $this->evaluateList($row, $position);
    }

    /**
     * Evaluates the filters from $position until the end of the list or the closing group.
     * AND binds tighter than OR (SQL semantics): "a and b or c" is "(a and b) or c".
     * A group that follows a condition is joined to it with AND.
     *
     * @param RowInterface $row The row to evaluate
     * @param int $position Current position in the filter list; moved past the consumed filters
     * @param bool|null $firstValue Value of the first condition, already evaluated (the one inside startGroup)
     * @return bool Whether the row matches the filter criteria
     */
    private function evaluateList(RowInterface $row, int &$position, ?bool $firstValue = null): bool
    {
        $orResult = false;
        $andResult = $firstValue;

        while ($position < count($this->filters)) {
            $filter = $this->filters[$position++];
            $operator = $filter[self::OPERATOR];

            if ($operator == self::CLOSE_GROUP) {
                break;
            }

            if ($operator == self::OPEN_GROUP) {
                $value = $this->evaluateList($row, $position, $this->evaluateFilter($row, $filter));
                $operator = self::AND_OPERATOR;
            } else {
                $value = $this->evaluateFilter($row, $filter);
            }

            if ($andResult === null) {
                $andResult = $value;
            } elseif ($operator == self::OR_OPERATOR) {
                $orResult = $orResult || $andResult;
                $andResult = $value;
            } else {
                $andResult = $andResult && $value;
            }
        }

        return $orResult || ($andResult ?? true);
    }

    /**
     * Evaluate a single filter against a row
     *
     * @param RowInterface $row
     * @param array $filter
     * @return bool
     */
    private function evaluateFilter(RowInterface $row, array $filter): bool
    {
        $field = $filter[self::FIELD];
        $relation = $filter[self::RELATION];
        $value = $filter[self::VALUE];
        $fieldValue = $this->getFieldValue($row, $field);

        return $this->evaluateCondition($row, $field, $relation, $value, $fieldValue);
    }

    /**
     * Evaluates a single condition based on the relation type
     *
     * @param RowInterface $row The row being evaluated
     * @param string $field The field name
     * @param Relation $relation The relation type
     * @param mixed $value The value to compare against
     * @param mixed $fieldValue The field value (pre-processed)
     * @return bool Whether the condition is true
     */
    private function evaluateCondition(RowInterface $row, string $field, Relation $relation, mixed $value, mixed $fieldValue): bool
    {
        return match ($relation) {
            Relation::Equal => $fieldValue == $value,
            Relation::GreaterThan => $fieldValue > $value,
            Relation::LessThan => $fieldValue < $value,
            Relation::GreaterThanOrEqualTo => $fieldValue >= $value,
            Relation::LessThanOrEqualTo => $fieldValue <= $value,
            Relation::NotEqual => $fieldValue != $value,
            Relation::StartsWith => str_starts_with($fieldValue, $value),
            Relation::In => in_array($fieldValue, $value),
            Relation::NotIn => !in_array($fieldValue, $value),
            Relation::IsNull => is_null($row->get($field)),
            Relation::IsNotNull => !is_null($row->get($field)),
            default => str_contains($fieldValue, $value),
        };
    }

    /**
     * Get field value and handle nulls for string operations
     *
     * @param RowInterface $row
     * @param string $field
     * @return mixed
     */
    private function getFieldValue(RowInterface $row, string $field): mixed
    {
        $value = $row->get($field);

        // For string operations, we convert null to empty string
        if (is_null($value)) {
            return "";
        }

        return $value;
    }

    /**
     * @param string $name Field name
     * @param Relation $relation Relation enum
     * @param mixed $value Field string value
     * @return static
     * @desc Add a single string comparison to filter.
     */
    public function and(string $name, Relation $relation, mixed $value = null): static
    {
        $this->filters[] = [self::AND_OPERATOR, $name, $relation, $value];
        return $this;
    }

    /**
     * @param string $name Field name
     * @param Relation $relation Relation enum
     * @param mixed $value Field string value
     * @return static
     * @desc Add a single string comparison to filter. This comparison use the OR operator.
     */
    public function or(string $name, Relation $relation, mixed $value): static
    {
        $this->filters[] = [self::OR_OPERATOR, $name, $relation, $value];
        return $this;
    }

    /**
     * Add a "("
     * @return static
     */
    public function startGroup(string $name, Relation $relation, mixed $value): static
    {
        $this->filters[] = [self::OPEN_GROUP, $name, $relation, $value];
        return $this;
    }

    /**
     * Add a ")"
     * @return static
     */
    public function endGroup(): static
    {
        $this->filters[] = [self::CLOSE_GROUP, "", "", ""];
        return $this;
    }

    /**
     * @return array
     */
    public function getRawFilters(): array
    {
        return $this->filters;
    }
}
