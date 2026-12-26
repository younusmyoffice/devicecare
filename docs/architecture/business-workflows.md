# Business workflows

Representative paths from the status enums. Some intermediate steps are optional. Cancellation and hold edges depend on the current state.

## Repair

```mermaid
flowchart LR
    Booked --> TechnicianAssigned --> PickedUp --> Diagnosed --> QuoteSent
    QuoteSent --> Approved --> InProgress --> QualityCheck --> Ready --> Delivered --> Completed
    QuoteSent --> Rejected --> Ready
    InProgress --> OnHold --> InProgress
```

See [RepairStatus](../../app/Enums/RepairStatus.php). Rejecting a quote never authorizes work.

## Buyback

```mermaid
flowchart LR
    Requested --> AgentAssigned --> Inspected --> OfferFinal
    OfferFinal --> Accepted --> Paid --> Received
    OfferFinal --> Rejected
```

See [BuybackStatus](../../app/Enums/BuybackStatus.php). The online estimate precedes physical inspection.

## Collection

```mermaid
flowchart LR
    Requested --> Scheduled --> AgentAssigned --> Collected --> Paid --> Delivered --> Processed --> CertificateIssued
    Scheduled --> Cancelled
```

See [ScrapStatus](../../app/Enums/ScrapStatus.php). A status change alone cannot substantiate an environmental claim.
