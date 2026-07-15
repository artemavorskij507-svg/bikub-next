import { Icon } from '../shared/Icon';
import { statusLabel } from '../../utilities/status';

const stages = ['submitted', 'accepted', 'in_progress', 'completed'];

export function OrderTimeline({ status }: { status: string }) {
  const current = stages.indexOf(status);
  const stopped = status === 'cancelled' || status === 'disputed';
  return <ol className="cos-timeline">{stages.map((stage, index) => {
    const complete = !stopped && current >= 0 && index < current;
    const active = !stopped && index === current;
    return <li key={stage} className={complete ? 'is-complete' : active ? 'is-current' : stopped ? 'is-stopped' : ''}><span className="cos-timeline-marker">{complete ? <Icon name="check"/> : index + 1}</span><b>{statusLabel(stage)}</b></li>;
  })}</ol>;
}
