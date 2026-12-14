import { createRoot } from 'react-dom/client';
import { LineupBoard, type BoardConfig } from './LineupBoard';
import './styles.css';

document.querySelectorAll<HTMLElement>('[data-lineup-board]').forEach((element) => {
    const config = JSON.parse(element.dataset.config ?? '{}') as BoardConfig;

    createRoot(element).render(<LineupBoard config={config} />);
});
