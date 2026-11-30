export interface WhatWorksGroup {
    name: string;
    posts: number;
    average_engagement: number;
    lift: number | null;
    reliable: boolean;
}

export type WhatWorksDimension =
    | 'format'
    | 'hook'
    | 'length'
    | 'label'
    | 'hashtag'
    | 'weekday';

export interface WhatWorksReport {
    period: number;
    posts: number;
    average_engagement: number | null;
    groups: Record<WhatWorksDimension, WhatWorksGroup[]>;
    findings: string[];
}

export interface WhatWorksPageProps {
    report: WhatWorksReport;
    periods: number[];
}
