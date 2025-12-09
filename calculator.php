<?php
declare(strict_types=1);

/**
 * calculator.php
 * A simple, object-oriented calculator implemented with classes.
 *
 * Usage (CLI):
 *   php calculator.php add 5 7
 *   php calculator.php sub 10 4
 *   php calculator.php mul 3 2
 *   php calculator.php div 20 5
 *
 * Or use as a library:
 *   require 'calculator.php';
 *   $calc = new Calculator();
 *   echo $calc->add(2, 3);
 */

/** Custom exception for calculator-specific errors */
class CalculatorException extends \Exception {}

/** Interface for binary operations */
interface BinaryOperation
{
    public function compute(float $a, float $b): float;
}

/** Concrete operations implementing BinaryOperation */
class AddOperation implements BinaryOperation
{
    public function compute(float $a, float $b): float
    {
        return $a + $b;
    }
}

class SubtractOperation implements BinaryOperation
{
    public function compute(float $a, float $b): float
    {
        return $a - $b;
    }
}

class MultiplyOperation implements BinaryOperation
{
    public function compute(float $a, float $b): float
    {
        return $a * $b;
    }
}

class DivideOperation implements BinaryOperation
{
    public function compute(float $a, float $b): float
    {
        if ($b == 0.0) {
            throw new CalculatorException('Division by zero');
        }
        return $a / $b;
    }
}

/**
 * Calculator aggregates operations and exposes simple methods.
 */
class Calculator
{
    private BinaryOperation $adder;
    private BinaryOperation $subtractor;
    private BinaryOperation $multiplier;
    private BinaryOperation $divider;

    public function __construct(
        ?BinaryOperation $adder = null,
        ?BinaryOperation $subtractor = null,
        ?BinaryOperation $multiplier = null,
        ?BinaryOperation $divider = null
    ) {
        $this->adder = $adder ?? new AddOperation();
        $this->subtractor = $subtractor ?? new SubtractOperation();
        $this->multiplier = $multiplier ?? new MultiplyOperation();
        $this->divider = $divider ?? new DivideOperation();
    }

    public function add(float $a, float $b): float
    {
        return $this->adder->compute($a, $b);
    }

    public function subtract(float $a, float $b): float
    {
        return $this->subtractor->compute($a, $b);
    }

    public function multiply(float $a, float $b): float
    {
        return $this->multiplier->compute($a, $b);
    }

    public function divide(float $a, float $b): float
    {
        return $this->divider->compute($a, $b);
    }

    /**
     * Evaluate an expression like "3 + 4 * 2" using PHP's tokenizer.
     * Safe, supports + - * / and parentheses. Left-associative, normal precedence.
     */
    public function evaluate(string $expr): float
    {
        // Remove whitespace
        $expr = preg_replace('/\s+/', '', $expr);
        if ($expr === null || $expr === '') {
            throw new CalculatorException('Empty expression');
        }

        // Shunting-yard algorithm to convert to RPN, then evaluate
        $output = [];
        $ops = [];

        $tokens = preg_split('/(?<=[+\-*/()])|(?=[+\-*/()])/', $expr);
        if ($tokens === false) {
            throw new CalculatorException('Tokenization failed');
        }

        $precedence = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];

        foreach ($tokens as $t) {
            if ($t === '') continue;
            if (is_numeric($t)) {
                $output[] = (float)$t;
            } elseif (isset($precedence[$t])) {
                while (!empty($ops)) {
                    $top = end($ops);
                    if ($top === '(') break;
                    if ($precedence[$top] >= $precedence[$t]) {
                        $output[] = array_pop($ops);
                    } else {
                        break;
                    }
                }
                $ops[] = $t;
            } elseif ($t === '(') {
                $ops[] = $t;
            } elseif ($t === ')') {
                while (!empty($ops) && end($ops) !== '(') {
                    $output[] = array_pop($ops);
                }
                if (empty($ops) || array_pop($ops) !== '(') {
                    throw new CalculatorException('Mismatched parentheses');
                }
            } else {
                throw new CalculatorException('Invalid token: ' . $t);
            }
        }

        while (!empty($ops)) {
            $op = array_pop($ops);
            if ($op === '(' || $op === ')') {
                throw new CalculatorException('Mismatched parentheses');
            }
            $output[] = $op;
        }

        // Evaluate RPN
        $stack = [];
        foreach ($output as $item) {
            if (is_float($item)) {
                $stack[] = $item;
            } else {
                if (count($stack) < 2) {
                    throw new CalculatorException('Malformed expression');
                }
                $b = array_pop($stack);
                $a = array_pop($stack);
                switch ($item) {
                    case '+': $stack[] = $this->add($a, $b); break;
                    case '-': $stack[] = $this->subtract($a, $b); break;
                    case '*': $stack[] = $this->multiply($a, $b); break;
                    case '/': $stack[] = $this->divide($a, $b); break;
                    default:
                        throw new CalculatorException('Unknown operator: ' . $item);
                }
            }
        }

        if (count($stack) !== 1) {
            throw new CalculatorException('Malformed expression');
        }

        return (float)$stack[0];
    }
}

// --- CLI entrypoint ---
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['argv'][0] ?? '')) {
    $usage = "Usage: php calculator.php <add|sub|mul|div|eval> <a> <b>\n" .
             "Examples:\n" .
             "  php calculator.php add 5 7\n" .
             "  php calculator.php eval \"3 + 4 * (2 - 1)\"\n";

    $argv = $_SERVER['argv'];
    $cmd = $argv[1] ?? null;

    try {
        $calc = new Calculator();
        switch ($cmd) {
            case 'add':
            case 'sub':
            case 'mul':
            case 'div':
                if (!isset($argv[2], $argv[3])) {
                    fwrite(STDERR, $usage);
                    exit(1);
                }
                $a = (float)$argv[2];
                $b = (float)$argv[3];
                $result = match ($cmd) {
                    'add' => $calc->add($a, $b),
                    'sub' => $calc->subtract($a, $b),
                    'mul' => $calc->multiply($a, $b),
                    'div' => $calc->divide($a, $b),
                };
                echo $result . PHP_EOL;
                break;

            case 'eval':
                if (!isset($argv[2])) {
                    fwrite(STDERR, $usage);
                    exit(1);
                }
                $expr = (string)$argv[2];
                echo $calc->evaluate($expr) . PHP_EOL;
                break;

            default:
                fwrite(STDERR, $usage);
                exit(1);
        }
    } catch (CalculatorException $e) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    } catch (Throwable $t) {
        fwrite(STDERR, 'Unexpected error: ' . $t->getMessage() . PHP_EOL);
        exit(1);
    }
}
