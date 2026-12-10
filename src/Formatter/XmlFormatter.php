<?php

namespace ByJG\AnyDataset\Core\Formatter;

use ByJG\AnyDataset\Core\GenericIterator;
use ByJG\XmlUtil\XmlDocument;
use ByJG\XmlUtil\XmlNode;

class XmlFormatter extends BaseFormatter
{
    /**
     * Return a DOMNode representing AnyDataset
     *
     * @param array $collection
     * @return XmlNode
     */
    protected function anydatasetXml(array $collection): XmlNode
    {
        $anyDataSet = new XmlDocument("<anydataset></anydataset>");
        foreach ($collection as $sr) {
            $this->rowXml($sr, $anyDataSet);
        }

        return $anyDataSet;
    }

    /**
     * @param array $row
     * @return XmlNode
     */
    protected function rowXml(array $row, ?XmlDocument $parentDocument = null): XmlNode
    {
        if (!empty($parentDocument)) {
            $node = $parentDocument->appendChild('row');
        } else {
            $node = new XmlDocument("<row></row>");
        }
        foreach ($row as $key => $value) {
            foreach ((array)$value as $valueItem) {
                $field = $node->appendChild("field", $valueItem);
                $field->addAttribute("name", $key);
            }
        }
        return $node;
    }


    /**
     * @return XmlNode The anydataset document for an iterator, or the row node for a single row
     */
    protected function xml(): XmlNode
    {
        if ($this->object instanceof GenericIterator) {
            return $this->anydatasetXml($this->object->toArray());
        }
        return $this->rowXml($this->object->toArray());
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function raw(): mixed
    {
        if ($this->object instanceof GenericIterator) {
            return $this->xml()->DOMDocument();
        }
        return $this->xml()->DOMNode();
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function toText(): string|false
    {
        return $this->xml()->DOMDocument()->saveXML();
    }
}
