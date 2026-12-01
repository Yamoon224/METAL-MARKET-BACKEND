<?php

namespace App\Modules\Catalog\Services\Import;

use InvalidArgumentException;

/**
 * Reads a SQL dump that only contains `INSERT INTO products_import (cols) VALUES (...), (...);`.
 * Nothing is ever executed: the text is tokenised and every other statement is rejected.
 */
class SqlInsertParser
{
    /**
     * @return list<array<string, string|null>> raw rows keyed by the column names written in the file
     */
    public function parse(string $sql): array
    {
        $rows = [];

        foreach ($this->splitStatements($sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }

            $rows = array_merge($rows, $this->parseInsert($statement));
        }

        return $rows;
    }

    /**
     * Splits on ";" outside quotes and drops comments.
     *
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $quote = null;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if ($quote !== null) {
                $current .= $char;

                if ($char === '\\' && $quote === "'" && $i + 1 < $length) {
                    $current .= $sql[++$i];
                } elseif ($char === $quote) {
                    if (($sql[$i + 1] ?? '') === $quote) {
                        $current .= $sql[++$i];
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            $isLineComment = ($char === '-' && ($sql[$i + 1] ?? '') === '-') || $char === '#';
            if ($isLineComment) {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if ($char === '/' && ($sql[$i + 1] ?? '') === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $length : $end + 1;

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $current .= $char;

                continue;
            }

            if ($char === ';') {
                $statements[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        if ($quote !== null) {
            throw new InvalidArgumentException('Fichier SQL invalide : guillemet non fermé.');
        }

        $statements[] = $current;

        return $statements;
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function parseInsert(string $statement): array
    {
        $pattern = '/^INSERT\s+(?:IGNORE\s+)?INTO\s+[`"]?'.ImportColumns::TABLE.'[`"]?\s*\(([^)]*)\)\s*VALUES\s*/i';

        if (! preg_match($pattern, $statement, $match)) {
            $preview = mb_substr((string) preg_replace('/\s+/', ' ', $statement), 0, 60);

            throw new InvalidArgumentException(
                'Instruction SQL non autorisée : « '.$preview.' ». Seuls les INSERT INTO '.ImportColumns::TABLE.' sont acceptés.'
            );
        }

        $columns = array_map(fn (string $column) => trim($column, " \t\n\r`\"'"), explode(',', $match[1]));
        $values = substr($statement, strlen($match[0]));

        $rows = [];
        foreach ($this->parseTuples($values) as $tuple) {
            if (count($tuple) !== count($columns)) {
                throw new InvalidArgumentException('Nombre de valeurs différent du nombre de colonnes dans un INSERT.');
            }

            $rows[] = array_combine($columns, $tuple);
        }

        return $rows;
    }

    /**
     * @return list<list<string|null>>
     */
    private function parseTuples(string $values): array
    {
        $tuples = [];
        $length = strlen($values);
        $i = 0;

        while ($i < $length) {
            while ($i < $length && (ctype_space($values[$i]) || $values[$i] === ',')) {
                $i++;
            }

            if ($i >= $length) {
                break;
            }

            if ($values[$i] !== '(') {
                throw new InvalidArgumentException('Fichier SQL invalide : "(" attendu après VALUES.');
            }

            $i++;
            $tuple = [];

            while (true) {
                while ($i < $length && ctype_space($values[$i])) {
                    $i++;
                }

                $tuple[] = $this->parseValue($values, $i);

                while ($i < $length && ctype_space($values[$i])) {
                    $i++;
                }

                $next = $values[$i] ?? '';

                if ($next === ',') {
                    $i++;

                    continue;
                }

                if ($next === ')') {
                    $i++;
                    break;
                }

                throw new InvalidArgumentException('Fichier SQL invalide : valeur mal formée.');
            }

            $tuples[] = $tuple;
        }

        return $tuples;
    }

    private function parseValue(string $values, int &$i): ?string
    {
        $length = strlen($values);
        $char = $values[$i] ?? '';

        if ($char === "'" || $char === '"') {
            $quote = $char;
            $i++;
            $value = '';

            while ($i < $length) {
                $current = $values[$i];

                if ($current === '\\' && $i + 1 < $length) {
                    $value .= match ($values[$i + 1]) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        '0' => "\0",
                        default => $values[$i + 1],
                    };
                    $i += 2;

                    continue;
                }

                if ($current === $quote) {
                    if (($values[$i + 1] ?? '') === $quote) {
                        $value .= $quote;
                        $i += 2;

                        continue;
                    }

                    $i++;

                    return $value;
                }

                $value .= $current;
                $i++;
            }

            throw new InvalidArgumentException('Fichier SQL invalide : chaîne non fermée.');
        }

        $start = $i;
        while ($i < $length && $values[$i] !== ',' && $values[$i] !== ')') {
            $i++;
        }

        $token = trim(substr($values, $start, $i - $start));

        if (strcasecmp($token, 'NULL') === 0) {
            return null;
        }

        if (in_array(strtoupper($token), ['TRUE', 'FALSE'], true)) {
            return strtoupper($token) === 'TRUE' ? '1' : '0';
        }

        if ($token === '' || ! is_numeric($token)) {
            throw new InvalidArgumentException("Fichier SQL invalide : valeur non autorisée « {$token} » (fonctions et sous-requêtes refusées).");
        }

        return $token;
    }
}
