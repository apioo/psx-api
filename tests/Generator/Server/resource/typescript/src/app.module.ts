import { Module } from '@nestjs/common';
import { controllers } from './controller/index.js';

@Module({
  controllers: [...controllers],
  // register here the services which your controllers need
  providers: [],
})
export class AppModule {}
