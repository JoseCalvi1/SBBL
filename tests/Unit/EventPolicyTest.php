<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\User;
use App\Policies\EventPolicy;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class EventPolicyTest extends TestCase
{
    private EventPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new EventPolicy();
    }

    private function makeUser(int $id, array $roles = []): User
    {
        $user = new class($roles) extends User {
            private array $fakeRoles;

            public function __construct(array $fakeRoles = [])
            {
                parent::__construct();
                $this->fakeRoles = $fakeRoles;
            }

            public function hasRole($role): bool
            {
                return in_array($role, $this->fakeRoles, true);
            }

            public function hasAnyRole($roles): bool
            {
                foreach ((array) $roles as $role) {
                    if ($this->hasRole($role)) {
                        return true;
                    }
                }
                return false;
            }
        };

        $user->id = $id;
        return $user;
    }

    private function makeEvent(string $status, int $createdBy = 10, string $beys = 'ranking', array $judgeIds = []): Event
    {
        $event = new Event();
        $event->status = $status;
        $event->created_by = $createdBy;
        $event->beys = $beys;
        $event->name = 'Torneo Test';

        $judges = new Collection(array_map(fn ($id) => $this->makeUser($id), $judgeIds));
        $event->setRelation('judges', $judges);

        return $event;
    }

    public function test_completed_and_closed_and_invalid_events_are_only_editable_by_admin(): void
    {
        $admin = $this->makeUser(1, ['admin']);
        $juez = $this->makeUser(2, ['juez']);
        $arbitro = $this->makeUser(3, ['arbitro']);
        $revisor = $this->makeUser(4, ['revisor']);
        $creator = $this->makeUser(10, []);
        $helper = $this->makeUser(20, []);
        $player = $this->makeUser(30, []);

        foreach (['COMPLETED', 'CLOSED', 'INVALID'] as $lockedStatus) {
            $event = $this->makeEvent($lockedStatus, 10, 'ranking', [20]);

            $this->assertTrue($this->policy->manageArena($admin, $event), "Admin should manage {$lockedStatus}");
            $this->assertTrue($this->policy->editEvent($admin, $event), "Admin should edit {$lockedStatus}");
            $this->assertTrue($this->policy->deleteEvent($admin, $event), "Admin should delete {$lockedStatus}");
            $this->assertTrue($this->policy->editDeck($admin, $event, 30), "Admin should edit deck on {$lockedStatus}");
            $this->assertTrue($this->policy->updatePuestos($admin, $event), "Admin should update puestos on {$lockedStatus}");

            foreach ([$juez, $arbitro, $revisor, $creator, $helper, $player] as $nonAdmin) {
                $this->assertFalse($this->policy->manageArena($nonAdmin, $event), "Non-admin should NOT manage {$lockedStatus}");
                $this->assertFalse($this->policy->editEvent($nonAdmin, $event), "Non-admin should NOT edit {$lockedStatus}");
                $this->assertFalse($this->policy->deleteEvent($nonAdmin, $event), "Non-admin should NOT delete {$lockedStatus}");
                $this->assertFalse($this->policy->manageStaff($nonAdmin, $event), "Non-admin should NOT manage staff on {$lockedStatus}");
                $this->assertFalse($this->policy->toggleSelfStaff($nonAdmin, $event), "Non-admin should NOT toggle staff on {$lockedStatus}");
                $this->assertFalse($this->policy->editDeck($nonAdmin, $event, $nonAdmin->id), "Non-admin should NOT edit own deck on {$lockedStatus}");
                $this->assertFalse($this->policy->updatePuestos($nonAdmin, $event), "Non-admin should NOT update puestos on {$lockedStatus}");
                $this->assertFalse($this->policy->changeStatus($nonAdmin, $event), "Non-admin should NOT change status on {$lockedStatus}");
                $this->assertFalse($this->policy->validateScores($nonAdmin, $event), "Non-admin should NOT validate scores on {$lockedStatus}");
            }
        }
    }

    public function test_open_live_and_pending_events_allow_staff_and_creator_appropriately(): void
    {
        $juez = $this->makeUser(2, ['juez']);
        $creator = $this->makeUser(10, []);
        $helper = $this->makeUser(20, []);
        $player = $this->makeUser(30, []);

        $openEvent = $this->makeEvent('OPEN', 10, 'ranking', [20]);
        $this->assertTrue($this->policy->editDeck($player, $openEvent, 30));
        $this->assertFalse($this->policy->editDeck($player, $openEvent, 10));
        $this->assertTrue($this->policy->manageArena($juez, $openEvent));
        $this->assertTrue($this->policy->manageArena($creator, $openEvent));
        $this->assertTrue($this->policy->manageArena($helper, $openEvent));
        $this->assertFalse($this->policy->manageArena($player, $openEvent));

        $liveEvent = $this->makeEvent('LIVE', 10, 'ranking', [20]);
        $this->assertFalse($this->policy->editDeck($player, $liveEvent, 30));
        $this->assertTrue($this->policy->editDeck($juez, $liveEvent, 30));

        $pendingEvent = $this->makeEvent('PENDING', 10, 'ranking', [20]);
        $this->assertTrue($this->policy->manageArena($juez, $pendingEvent));
        $this->assertTrue($this->policy->validateScores($juez, $pendingEvent));
        $this->assertFalse($this->policy->validateScores($creator, $pendingEvent));
    }
}
