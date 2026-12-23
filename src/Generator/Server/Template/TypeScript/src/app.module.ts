import { Module } from '@nestjs/common';
import { controllers } from './controller/index.js';
import { services } from './service/index.js';

@Module({
  controllers: [...controllers],
  providers: [...services],
})
export class AppModule {}
