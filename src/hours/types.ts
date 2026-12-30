export type DayKey = 'mon' | 'tue' | 'wed' | 'thu' | 'fri' | 'sat' | 'sun';

export interface TimeRange {
	opens: string;
	closes: string;
}

export interface SpecialDay {
	date: string;
	label: string;
	ranges: TimeRange[];
}

export type WeeklyHours = Partial< Record< DayKey, TimeRange[] > >;

export type Attributes = {
	locationName: string;
	timezone: string;
	hours: WeeklyHours;
	specialDays: SpecialDay[];
	showStatus: boolean;
	structuredData: boolean;
};
