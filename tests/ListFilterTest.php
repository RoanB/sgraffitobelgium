<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ListFilterTest extends TestCase {

	protected function setUp(): void {
		$_POST = [];
	}

	private function get_pager(): \Skeleton\Pager\Web\Pager {
		return new \Skeleton\Pager\Web\Pager('sgraffito');
	}

	public function testSelectFilterAppliesCondition(): void {
		$pager = $this->get_pager();
		$_POST = ['filter' => ['style_id' => '3']];

		$definitions = \List_Filter::apply($pager, [
			['field' => 'style_id', 'type' => 'select', 'label' => 'Style'],
			['field' => 'created', 'type' => 'daterange', 'label' => 'Created'],
		]);

		$conditions = $pager->get_conditions();
		$this->assertArrayHasKey('sgraffito.style_id', $conditions);

		// The value must be backfilled into the definition for the form
		$this->assertSame('3', $definitions[0]['value']);
		$this->assertSame('', $definitions[1]['value_from']);
	}

	public function testInvalidSelectValueIsIgnored(): void {
		$pager = $this->get_pager();
		$_POST = ['filter' => ['style_id' => 'not-a-number']];

		\List_Filter::apply($pager, [
			['field' => 'style_id', 'type' => 'select', 'label' => 'Style'],
		]);

		$this->assertArrayNotHasKey('sgraffito.style_id', $pager->get_conditions());
	}

	public function testChoicesFilterAcceptsListedValuesOnly(): void {
		$pager = $this->get_pager();
		$_POST = ['filter' => ['figurative_decorative' => 'figurative']];

		\List_Filter::apply($pager, [
			['field' => 'figurative_decorative', 'type' => 'select', 'label' => 'Figurative / Decorative', 'choices' => ['figurative' => 'Figurative', 'decorative' => 'Decorative']],
		]);

		$this->assertArrayHasKey('sgraffito.figurative_decorative', $pager->get_conditions());

		$pager = $this->get_pager();
		$_POST = ['filter' => ['figurative_decorative' => 'evil']];

		\List_Filter::apply($pager, [
			['field' => 'figurative_decorative', 'type' => 'select', 'label' => 'Figurative / Decorative', 'choices' => ['figurative' => 'Figurative', 'decorative' => 'Decorative']],
		]);

		$this->assertArrayNotHasKey('sgraffito.figurative_decorative', $pager->get_conditions());
	}

	public function testDateRangeAppliesBothBounds(): void {
		$pager = $this->get_pager();
		$_POST = ['filter' => ['created_from' => '2026-01-01', 'created_till' => '2026-02-01']];

		$definitions = \List_Filter::apply($pager, [
			['field' => 'created', 'type' => 'daterange', 'label' => 'Created'],
		]);

		$conditions = $pager->get_conditions()['sgraffito.created'];
		$this->assertCount(2, $conditions);

		$comparisons = [$conditions[0]->get_comparison(), $conditions[1]->get_comparison()];
		$this->assertContains('>=', $comparisons);
		$this->assertContains('<=', $comparisons);

		// Backfilled values must be plain dates again
		$this->assertSame('2026-01-01', $definitions[0]['value_from']);
		$this->assertSame('2026-02-01', $definitions[0]['value_till']);
	}

	public function testInvalidDatesAreIgnored(): void {
		$pager = $this->get_pager();
		$_POST = ['filter' => ['created_from' => 'not-a-date', 'created_till' => '2026-02-30']];

		\List_Filter::apply($pager, [
			['field' => 'created', 'type' => 'daterange', 'label' => 'Created'],
		]);

		$this->assertArrayNotHasKey('sgraffito.created', $pager->get_conditions());
	}

	public function testEmptyFilterAddsNoConditions(): void {
		$pager = $this->get_pager();
		$_POST = ['filter' => ['style_id' => '', 'created_from' => '', 'created_till' => '']];

		\List_Filter::apply($pager, [
			['field' => 'style_id', 'type' => 'select', 'label' => 'Style'],
			['field' => 'created', 'type' => 'daterange', 'label' => 'Created'],
		]);

		$conditions = $pager->get_conditions();
		$this->assertArrayNotHasKey('sgraffito.style_id', $conditions);
		$this->assertArrayNotHasKey('sgraffito.created', $conditions);
	}

}
