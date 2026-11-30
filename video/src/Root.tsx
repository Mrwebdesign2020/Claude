import { Composition, staticFile } from 'remotion';
import { WebsiteRoast, RoastProps } from './templates/WebsiteRoast';
import { RoastData } from './types';
import './fonts';

const FPS = 30;

export const RemotionRoot: React.FC = () => (
  <Composition
    id="WebsiteRoast"
    component={WebsiteRoast}
    width={1080}
    height={1920}
    fps={FPS}
    durationInFrames={FPS * 30}
    // The pipeline writes public/<id>/props.json; pass {"propsFile": "<id>/props.json"} to pick a video.
    defaultProps={{ propsFile: 'roast-demo/props.json' } as RoastProps}
    calculateMetadata={async ({ props }) => {
      const res = await fetch(staticFile(props.propsFile));
      if (!res.ok) throw new Error(`Cannot load ${props.propsFile}. Run: npm run make -- content/<script>.json`);
      const data = (await res.json()) as RoastData;
      return {
        durationInFrames: Math.ceil(data.timeline.total * FPS),
        props: { ...props, data },
      };
    }}
  />
);
