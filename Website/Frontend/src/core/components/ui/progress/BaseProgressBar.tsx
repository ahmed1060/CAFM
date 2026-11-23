import { Progress, type ProgressRootProps } from "@chakra-ui/react";

interface BaseProgressBarProps extends ProgressRootProps {
  label?: string;
}

export default function BaseProgressBar({
  label,
  value,
  ...props
}: BaseProgressBarProps) {
  return (
    <Progress.Root value={value} size="sm" {...props}>
      <Progress.Track borderRadius="full">
        <Progress.Range borderRadius="full" />
      </Progress.Track>
    </Progress.Root>
  );
}
