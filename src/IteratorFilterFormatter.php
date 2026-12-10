<?php

namespace ByJG\AnyDataset\Core;

use ByJG\AnyDataset\Core\Enum\Relation;

class IteratorFilterFormatter
{

    /**
     * Get Relation
     *
     * @param string $name
     * @param Relation $relation
     * @param array|string $value
     * @return string
     */
    public function getRelation(string $name, Relation $relation, mixed $value): string
    {
        if (is_array($value)) {
            foreach ($value as $key => $val) {
                $value[$key] = is_numeric($val) ? $val : "'$val'";
            }
            $value = "[" . implode(",", $value) . "]";
        } else {
            $value = is_numeric($value) ? $value : "'$value'";
        }

        switch ($relation) {
            case Relation::Equal:
                $return = "%$name == $value";
                break;

            case Relation::GreaterThan:
                $return = "%$name > $value";
                break;

            case Relation::LessThan:
                $return = "%$name < $value";
                break;

            case Relation::GreaterThanOrEqualTo:
                $return = "%$name >= $value";
                break;

            case Relation::LessThanOrEqualTo:
                $return = "%$name <= $value";
                break;

            case Relation::NotEqual:
                $return = "%$name != $value";
                break;

            case Relation::StartsWith:
                $return = " str_starts_with(%$name, $value) ";
                break;

            case Relation::In:
                $return = " in_array(%$name, $value) ";
                break;

            case Relation::NotIn:
                $return = " !in_array(%$name, $value) ";
                break;

            default: // Relation::Contains:
                $return = " str_contains(%$name, $value) ";
                break;
        }

        return $return;
    }

    /**
     * Get formatted field
     *
     * @param array $filters
     * @param array $params
     * @return string
     */
    public function format(array $filters, array &$params = []): string
    {
        return $this->getFilter($filters, $params);
    }

    /**
     * Get Filter
     *
     * @param array $filters
     * @param array $param
     * @return string
     */
    public function getFilter(array $filters, array &$param): string
    {
        $filter = "";
        $param = array();

        $first = true;
        foreach ($filters as $value) {
            if (!$first && $value[0] == "(") {
                // A group that follows a condition is joined to it with AND
                $filter .= " and ";
            }
            if (!$first || $value[0] == "(") {
                $filter .= $value[0];
            }
            $first = false;
            if ($value[0] == ")") {
                continue;
            }
            $filter .= $this->getRelation($value[1], $value[2], $value[3]);
        }

        return $filter;
    }
}
