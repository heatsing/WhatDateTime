<?php
declare(strict_types=1);
namespace WhatDateTime;

use DateTimeImmutable;
use InvalidArgumentException;

/** Form state for the age calculator, including the original date and AMP inputs. */
final class AgePage
{
    public int $year = 1990;
    public int $month = 3;
    public int $day = 15;
    public DateTimeImmutable $birth;
    public DateTimeImmutable $asof;
    public ?array $result = null;
    public array $facts = [];
    public string $error = '';

    public function __construct(?array $input)
    {
        $this->asof = new DateTimeImmutable('today');
        if ($input === null) return;
        try {
            Site::validate($input);
            if (isset($input['birth'])) {
                $date = Calculator::calendar((string)$input['birth']);
                $this->year = (int)$date->format('Y');
                $this->month = (int)$date->format('n');
                $this->day = (int)$date->format('j');
            } else {
                $this->year = self::number($input['pickYear'] ?? $input['birthYear'] ?? '', 9999);
                $this->month = self::number($input['birthMonth'] ?? '', 12);
                $this->day = self::number($input['birthDay'] ?? '', 31);
            }
            if (($input['asof'] ?? '') !== '') $this->asof = Calculator::calendar((string)$input['asof']);
            if (!checkdate($this->month, $this->day, $this->year)) {
                throw new InvalidArgumentException('That month has fewer days. Check the birth date and try again.');
            }
            $this->birth = Calculator::calendar(sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day));
            if (isset($input['edit'])) return;
            $this->result = Tools::run([
                'tool'=>'age', 'birth'=>$this->birth->format('Y-m-d'), 'asof'=>$this->asof->format('Y-m-d'),
            ]);
            require_once __DIR__.'/BirthFacts.php';
            $this->facts = BirthFacts::forDate($this->birth);
        } catch (InvalidArgumentException $exception) {
            $this->error = $exception->getMessage();
        }
    }

    private static function number(mixed $value, int $max): int
    {
        if (!preg_match('/^[0-9]{1,4}$/D', (string)$value) || (int)$value < 1 || (int)$value > $max) {
            throw new InvalidArgumentException('Enter a valid year, month, and day.');
        }
        return (int)$value;
    }

    public function questions(): array
    {
        $born = $this->birth->format('F j, Y');
        $when = $this->asof->format('F j, Y');
        $year = $this->birth->format('Y');
        $days = $this->result['table'][0][1];
        $total = number_format($days) . ($days === 1 ? ' day' : ' days');
        $facts = $this->facts;
        $items = [
            ['question'=>"How old am I if I was born on $born?",
             'answer'=>"On $when, your age is {$this->result['answer']} ($total in total)."],
            ['question'=>'What zodiac sign is ' . $this->birth->format('F j') . '?',
             'answer'=>"The usual Western zodiac sign for this date is {$facts['sign']}. Its element is " . strtolower($facts['element']) . '.'],
        ];
        if ($facts['generation']) {
            $items[] = ['question'=>"What generation is someone born in $year?",
                'answer'=>"This calculator uses the {$facts['generation']} label for birth years {$facts['years']}. Generational boundaries vary by source."];
        }
        if ($this->month === 2 && $this->day === 29) {
            $items[] = ['question'=>'When does a leap day birthday fall in other years?',
                'answer'=>'This calculator uses February 28 in common years and February 29 in leap years.'];
        }
        return $items;
    }
}
