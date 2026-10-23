<style>
   .care_calendar {
    }

    .calendar_header {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .care_filter {
        margin-bottom: 26px;
        display: flex;
        gap: 12px;
    }

    .calendar_table {
        width: 100%;
    }

    .calendar_table > tbody > * > * {
        border: 1px solid var(--zl-ink-55);
        padding: 4px;
        height: 30px;
        position: relative;
    }

    .calendar_table thead {
        text-transform: uppercase;
        font-size: 9px;
        letter-spacing: 2px;
    }

    .calendar_table > * > * > * {
        width: 14.2% !important;
    }

    .calendar_table .day-number {
        position: absolute;
        top: 3px;
        color: var(--blue_2);
        font-size: 9px;
    }

    .calendar_table .day-posts li:before {
        content: none;
    }

.calendar_table .day-posts {
    margin-top: 12px;
    display: flex;
    flex-direction: column-reverse;
}

    .calendar_table .day-posts li {
        margin-left: 0;
    }

.calendar_table .day-posts a {
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 3px;
    max-width: 60px;
    overflow: hidden;
    color: var(--blue_2);
}

    .calendar_table .empty {
        background: var(--blue_2);
        opacity: 0.2;
        border-color: var(--zl-ink-16);
    }

    .calendar_table .today {
        background: #ffffff;
    }


.calendar_table .day-posts a.sdelano {
    color: green;
}

.calendar_table .day-posts a.propushheno {
    color: red;
}









</style>