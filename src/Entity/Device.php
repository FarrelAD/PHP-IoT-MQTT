<?php

namespace App\Entity;

use App\Repository\DeviceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeviceRepository::class)]
class Device
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $deviceId = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    private ?string $status = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $lastSeenAt = null;

    /**
     * @var Collection<int, Telemetry>
     */
    #[ORM\OneToMany(targetEntity: Telemetry::class, mappedBy: 'device', orphanRemoval: true)]
    private Collection $telemetries;

    public function __construct()
    {
        $this->telemetries = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeviceId(): ?string
    {
        return $this->deviceId;
    }

    public function setDeviceId(string $deviceId): static
    {
        $this->deviceId = $deviceId;
        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getLastSeenAt(): ?\DateTimeInterface
    {
        return $this->lastSeenAt;
    }

    public function setLastSeenAt(?\DateTimeInterface $lastSeenAt): static
    {
        $this->lastSeenAt = $lastSeenAt;
        return $this;
    }

    /**
     * @return Collection<int, Telemetry>
     */
    public function getTelemetries(): Collection
    {
        return $this->telemetries;
    }

    public function addTelemetry(Telemetry $telemetry): static
    {
        if (!$this->telemetries->contains($telemetry)) {
            $this->telemetries->add($telemetry);
            $telemetry->setDevice($this);
        }
        return $this;
    }

    public function removeTelemetry(Telemetry $telemetry): static
    {
        if ($this->telemetries->removeElement($telemetry)) {
            // set the owning side to null (unless already changed)
            if ($telemetry->getDevice() === $this) {
                $telemetry->setDevice(null);
            }
        }
        return $this;
    }
}
